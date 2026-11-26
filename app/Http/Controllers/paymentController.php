<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\PaymentEnrollmentSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controlador de Gestão de Pagamentos e Facturação (`paymentController`).
 *
 * Responsável pelo ciclo financeiro completo:
 * - Listagem com filtros e indicadores de tesouraria;
 * - Registo de novos pagamentos (totais ou parcelados) com geração automática de factura;
 * - Confirmação e anulação de pagamentos com sincronização automática do estado da matrícula;
 * - Visualização e impressão A4 da factura oficial (`Factura-Recibo` ou `Factura Pró-Forma`).
 */
class paymentController extends Controller
{
    /**
     * Injecção do serviço que sincroniza Inscrição e Matrícula após cada alteração financeira.
     */
    public function __construct(
        private readonly PaymentEnrollmentSyncService $syncService,
    ) {}

    /**
     * Lista todos os pagamentos/facturas com suporte a pesquisa textual, filtro por estado
     * e método de pagamento, além dos cartões KPI de receita confirmada e pendente.
     */
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();
        $methodFilter = $request->string('payment_method')->toString();
        $search = trim($request->string('search')->toString());

        // Carregamento antecipado (eager loading) para evitar consultas N+1 na tabela.
        $query = Payment::with(['enrollment.course', 'registration.room'])
            ->latest('payment_date')
            ->latest('id');

        if ($statusFilter !== '' && in_array($statusFilter, Payment::STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        if ($methodFilter !== '' && in_array($methodFilter, Payment::METHODS, true)) {
            $query->where('payment_method', $methodFilter);
        }

        // Permite pesquisar pelo número da factura, referência, nome ou BI do candidato.
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('invoice_number', 'like', '%'.$search.'%')
                    ->orWhere('reference', 'like', '%'.$search.'%')
                    ->orWhereHas('enrollment', function ($enrollmentQuery) use ($search): void {
                        $enrollmentQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('number_of_identify', 'like', '%'.$search.'%');
                    });
            });
        }

        $payments = $query->paginate(10)->withQueryString();

        // Totais globais exibidos nos cartões de resumo no topo da página.
        $totalConfirmedAmount = (float) Payment::confirmed()->sum('amount');
        $confirmedCount = Payment::confirmed()->count();
        $pendingAmount = (float) Payment::pending()->sum('amount');
        $pendingCount = Payment::pending()->count();
        $totalCount = Payment::count();

        $methods = Payment::METHODS;
        $statuses = Payment::STATUSES;

        return view('admin.payment.list.index', compact(
            'payments',
            'totalConfirmedAmount',
            'confirmedCount',
            'pendingAmount',
            'pendingCount',
            'totalCount',
            'methods',
            'statuses',
            'statusFilter',
            'methodFilter',
            'search',
        ));
    }

    /**
     * Exibe o formulário de registo de novo pagamento.
     *
     * Aceita `?enrollment_id=` ou `?registration_id=` na URL para pré-seleccionar automaticamente
     * o candidato quando o utilizador vem dos detalhes de uma inscrição ou matrícula.
     */
    public function create(Request $request): View
    {
        $enrollments = Enrollment::with(['course', 'payments', 'registrations.room'])
            ->latest()
            ->get();

        $selectedEnrollmentId = $request->integer('enrollment_id') ?: null;
        $selectedRegistrationId = $request->integer('registration_id') ?: null;

        // Se apenas a matrícula foi informada na query string, resolve automaticamente a inscrição associada.
        if ($selectedRegistrationId !== null && $selectedEnrollmentId === null) {
            $registration = Registration::find($selectedRegistrationId);
            if ($registration) {
                $selectedEnrollmentId = (int) $registration->enrollment_id;
            }
        }

        $methods = Payment::METHODS;
        $statuses = [Payment::STATUS_CONFIRMED, Payment::STATUS_PENDING];

        return view('admin.payment.create.index', compact(
            'enrollments',
            'methods',
            'statuses',
            'selectedEnrollmentId',
            'selectedRegistrationId',
        ));
    }

    /**
     * Regista um novo pagamento, gera o número sequencial da factura e sincroniza a matrícula.
     *
     * Regras aplicadas:
     * 1. Bloqueia novo pagamento se o curso da inscrição já estiver totalmente liquidado;
     * 2. Impede pagamentos acima do saldo em dívida (evita cobrança duplicada/excedente);
     * 3. Vincula automaticamente a matrícula pendente/activa mais recente caso não seja informada;
     * 4. Executa persistência e sincronização dentro de uma transacção atómica (`DB::transaction`).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'registration_id' => ['nullable', 'integer', 'exists:registrations,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', Rule::in(Payment::METHODS)],
            'payment_date' => ['required', 'date'],
            'status' => ['required', Rule::in([Payment::STATUS_PENDING, Payment::STATUS_CONFIRMED])],
            'reference' => ['nullable', 'string', 'max:60', Rule::unique('payments', 'reference')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $enrollment = Enrollment::with(['course', 'payments', 'registrations'])
            ->findOrFail($validated['enrollment_id']);

        // Garante consistência entre a matrícula seleccionada e a inscrição do candidato.
        $registration = null;
        if (! empty($validated['registration_id'])) {
            $registration = Registration::findOrFail($validated['registration_id']);

            if ((int) $registration->enrollment_id !== (int) $enrollment->id) {
                return back()
                    ->withInput()
                    ->withErrors(['registration_id' => 'A matrícula selecionada não pertence a esta inscrição.']);
            }
        } else {
            $registration = $enrollment->registrations
                ->whereIn('status', [Registration::STATUS_PENDING, Registration::STATUS_ACTIVE])
                ->sortByDesc('id')
                ->first();
        }

        // Impede duplicação de pagamento para cursos já pagos na totalidade.
        if ($enrollment->hasConfirmedPayment()) {
            return back()
                ->withInput()
                ->withErrors(['enrollment_id' => 'Esta inscrição já possui o pagamento totalmente liquidado.']);
        }

        // Valida em cêntimos inteiros que o montante informado não ultrapassa o saldo em dívida do candidato.
        $remainingBalanceCents = $enrollment->remainingBalanceCents();
        $amountCents = Enrollment::toCents($validated['amount']);
        $amount = Enrollment::fromCents($amountCents);

        if ($remainingBalanceCents > 0 && $amountCents > $remainingBalanceCents) {
            return back()
                ->withInput()
                ->withErrors([
                    'amount' => 'O valor informado excede o saldo em dívida ('.number_format(Enrollment::fromCents($remainingBalanceCents), 2, ',', '.').' Kz).',
                ]);
        }

        // Caso nenhuma referência bancária tenha sido digitada, gera uma referência única automática.
        $reference = trim((string) ($validated['reference'] ?? ''));
        if ($reference === '') {
            $reference = Payment::generateReference();
        }

        $paymentDate = Carbon::parse($validated['payment_date']);

        // Transacção atómica: cria o pagamento com factura sequencial e sincroniza Inscrição/Matrícula.
        [$payment, $syncResult] = DB::transaction(function () use ($validated, $enrollment, $registration, $amount, $reference, $paymentDate): array {
            $payment = Payment::create([
                'invoice_number' => Payment::generateInvoiceNumber((int) $paymentDate->format('Y')),
                'reference' => $reference,
                'enrollment_id' => $enrollment->id,
                'registration_id' => $registration?->id,
                'amount' => $amount,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $paymentDate->toDateString(),
                'paid_at' => $validated['status'] === Payment::STATUS_CONFIRMED ? now() : null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $syncResult = $this->syncService->syncAfterPaymentChange($enrollment, $registration);

            return [$payment, $syncResult];
        });

        $message = "Pagamento registado e factura {$payment->invoice_number} gerada com sucesso.";
        if ($syncResult['confirmed_registrations'] > 0) {
            $message .= ' A matrícula associada foi confirmada automaticamente.';
        }

        return redirect()->route('payment.show', $payment->id)
            ->with('success', $message);
    }

    /**
     * Apresenta os detalhes do pagamento, resumo da factura, situação da matrícula e acções rápidas.
     */
    public function show(int $id): View
    {
        $payment = Payment::with([
            'enrollment.course',
            'enrollment.payments',
            'enrollment.registrations.room',
            'registration.room.course',
            'registration.room.teacher',
            'registration.room.classroom',
        ])->findOrFail($id);

        return view('admin.payment.details.index', compact('payment'));
    }

    /**
     * Renderiza o documento oficial da factura formatado em folha A4 para impressão / Guardar em PDF.
     *
     * Utiliza CSS `@media print` (sem dependência externa) para gerar Factura-Recibo,
     * Factura Pró-Forma ou Factura Anulada conforme o estado do pagamento.
     */
    public function invoice(int $id): View
    {
        $payment = Payment::with([
            'enrollment.course',
            'enrollment.payments',
            'registration.room.course',
            'registration.room.teacher',
            'registration.room.classroom',
        ])->findOrFail($id);

        return view('admin.payment.invoice.index', compact('payment'));
    }

    /**
     * Exibe o formulário de edição de um pagamento pendente.
     *
     * Por integridade contabilística, pagamentos confirmados ou anulados são imutáveis.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'enrollment.payments', 'registration.room'])
            ->findOrFail($id);

        if ($payment->isConfirmed() || $payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Um pagamento confirmado ou anulado é imutável e não pode ser editado.');
        }

        $methods = Payment::METHODS;
        $statuses = Payment::STATUSES;

        return view('admin.payment.edit.index', compact('payment', 'methods', 'statuses'));
    }

    /**
     * Actualiza os dados de um pagamento pendente e reavalia o estado de confirmação da matrícula.
     *
     * Por integridade contabilística, pagamentos já `Confirmados` ou `Anulados` são imutáveis
     * e rejeitam qualquer tentativa de alteração (mesmo via pedido HTTP directo).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'enrollment.payments', 'registration'])
            ->findOrFail($id);

        if ($payment->isConfirmed() || $payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Um pagamento confirmado ou anulado é imutável e não pode ser editado.')
                ->withErrors(['status' => 'Um pagamento confirmado ou anulado é imutável e não pode ser editado.']);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', Rule::in(Payment::METHODS)],
            'payment_date' => ['required', 'date'],
            'reference' => ['required', 'string', 'max:60', Rule::unique('payments', 'reference')->ignore($payment->id)],
            'status' => ['required', Rule::in(Payment::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Calcula em cêntimos inteiros o saldo disponível descontando os restantes pagamentos confirmados desta inscrição.
        $enrollment = $payment->enrollment;
        $otherConfirmedCents = 0;
        foreach ($enrollment->payments->where('id', '!=', $payment->id)->where('status', Payment::STATUS_CONFIRMED) as $otherPayment) {
            $otherConfirmedCents += Enrollment::toCents($otherPayment->amount);
        }

        $courseValueCents = $enrollment->courseValueCents();
        $maxAllowedCents = max(0, $courseValueCents - $otherConfirmedCents);
        $newAmountCents = Enrollment::toCents($validated['amount']);
        $newAmount = Enrollment::fromCents($newAmountCents);

        if ($courseValueCents > 0 && $newAmountCents > $maxAllowedCents) {
            return back()
                ->withInput()
                ->withErrors([
                    'amount' => 'O valor informado excede o saldo disponível do curso ('.number_format(Enrollment::fromCents($maxAllowedCents), 2, ',', '.').' Kz).',
                ]);
        }

        $syncResult = DB::transaction(function () use ($payment, $validated, $newAmount): array {
            $paidAt = $payment->paid_at;
            if ($validated['status'] === Payment::STATUS_CONFIRMED && $paidAt === null) {
                $paidAt = now();
            } elseif ($validated['status'] === Payment::STATUS_PENDING) {
                $paidAt = null;
            }

            $payment->update([
                'amount' => $newAmount,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'],
                'reference' => trim($validated['reference']),
                'status' => $validated['status'],
                'paid_at' => $paidAt,
                'notes' => $validated['notes'] ?? null,
            ]);

            return $this->syncService->syncAfterPaymentChange($payment->enrollment, $payment->registration);
        });

        $message = "Pagamento {$payment->invoice_number} actualizado com sucesso.";
        if ($syncResult['confirmed_registrations'] > 0) {
            $message .= ' Matrícula confirmada automaticamente.';
        } elseif ($syncResult['reverted_registrations'] > 0) {
            $message .= ' A matrícula associada regressou ao estado Pendente.';
        }

        return redirect()->route('payment.show', $payment->id)
            ->with('success', $message);
    }

    /**
     * Acção rápida para confirmar um pagamento pendente (`Pendente` -> `Confirmado`).
     *
     * Ao confirmar, regista `paid_at`, valida a Factura-Recibo e dispara a confirmação
     * automática da matrícula pendente associada com atribuição do nº de estudante.
     */
    public function confirm(int $id): RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'registration'])->findOrFail($id);

        if ($payment->isConfirmed()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('success', 'Este pagamento já se encontra confirmado.');
        }

        $syncResult = DB::transaction(function () use ($payment): array {
            $payment->update([
                'status' => Payment::STATUS_CONFIRMED,
                'paid_at' => now(),
                'cancellation_reason' => null,
            ]);

            return $this->syncService->syncAfterPaymentChange($payment->enrollment, $payment->registration);
        });

        $message = "Pagamento confirmado e factura-recibo {$payment->invoice_number} validada.";
        if ($syncResult['confirmed_registrations'] > 0) {
            $message .= ' A matrícula foi confirmada automaticamente!';
        }

        return redirect()->route('payment.show', $payment->id)
            ->with('success', $message);
    }

    /**
     * Elimina logicamente (SoftDelete) um registo de pagamento pendente.
     *
     * Por integridade contabilística, pagamentos `Confirmados` não podem ser eliminados.
     */
    public function destroy(int $id): RedirectResponse
    {
        $payment = Payment::findOrFail($id);

        if ($payment->isConfirmed()) {
            return redirect()->route('payment.index')
                ->with('error', 'Não é possível eliminar um pagamento confirmado.');
        }

        $payment->delete();

        return redirect()->route('payment.index')
            ->with('success', 'Registo de pagamento eliminado com sucesso.');
    }
}
