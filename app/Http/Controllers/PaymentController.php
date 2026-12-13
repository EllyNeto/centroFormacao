<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payment\AnnulPaymentRequest;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\ActivityLogger;
use App\Services\PaymentEnrollmentSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controlador de Gestão de Pagamentos, Saldos, Facturas e Recibos (`paymentController`).
 *
 * Gere toda a tesouraria académica: listagem com filtros e totais, emissão de
 * facturas pró-forma/oficiais, confirmação com geração de recibo, anulação
 * auditada e sincronização automática com inscrições e matrículas.
 */
class PaymentController extends Controller
{
    /**
     * Injeta os serviços de sincronização financeira e auditoria.
     */
    public function __construct(
        private readonly PaymentEnrollmentSyncService $syncService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Lista os pagamentos registados com filtros por estado, método, tipo e pesquisa livre.
     */
    public function index(Request $request): View
    {
        // Lê os filtros enviados na query string
        $statusFilter = $request->string('status')->toString();
        $methodFilter = $request->string('payment_method')->toString();
        $typeFilter = $request->string('payment_type')->toString();
        $search = trim($request->string('search')->toString());

        // Inicia a consulta ordenada por data de pagamento e ID mais recente
        $query = Payment::with(['enrollment.course', 'registration.room'])
            ->latest('payment_date')
            ->latest('id');

        // Aplica filtros de estado, método de pagamento e categoria quando válidos
        if ($statusFilter !== '' && in_array($statusFilter, Payment::ALL_STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        if ($methodFilter !== '' && in_array($methodFilter, Payment::METHODS, true)) {
            $query->where('payment_method', $methodFilter);
        }

        if ($typeFilter !== '' && in_array($typeFilter, Payment::TYPES, true)) {
            $query->where('payment_type', $typeFilter);
        }

        // Permite pesquisar por número de factura, recibo, referência, nome ou BI do formando.
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like): void {
                $builder->where('invoice_number', 'like', $like)
                    ->orWhere('receipt_number', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhereHas('enrollment', function ($enrollmentQuery) use ($like): void {
                        $enrollmentQuery->where('name', 'like', $like)
                            ->orWhere('number_of_identify', 'like', $like);
                    });
            });
        }

        $payments = $query->paginate(10)->withQueryString();

        // Indicadores financeiros exibidos no topo da listagem.
        $totalConfirmedAmount = (float) Payment::confirmed()->sum('amount');
        $confirmedCount = Payment::confirmed()->count();
        $pendingAmount = (float) Payment::pending()->sum('amount');
        $pendingCount = Payment::pending()->count();
        $totalCount = Payment::count();

        $methods = Payment::METHODS;
        $statuses = Payment::ALL_STATUSES;
        $types = Payment::TYPES;

        return view('admin.payment.list.index', compact(
            'payments',
            'totalConfirmedAmount',
            'confirmedCount',
            'pendingAmount',
            'pendingCount',
            'totalCount',
            'methods',
            'statuses',
            'types',
            'statusFilter',
            'methodFilter',
            'typeFilter',
            'search',
        ));
    }

    /**
     * Exibe o formulário de registo de novo pagamento com saldos pré-carregados.
     */
    public function create(Request $request): View
    {
        $enrollments = Enrollment::with(['course', 'payments', 'registrations.room'])
            ->latest()
            ->get();

        $selectedEnrollmentId = $request->integer('enrollment_id') ?: null;
        $selectedRegistrationId = $request->integer('registration_id') ?: null;

        // Se a página for aberta a partir de uma matrícula, pré-selecciona automaticamente a inscrição titular.
        if ($selectedRegistrationId !== null && $selectedEnrollmentId === null) {
            $registration = Registration::find($selectedRegistrationId);
            if ($registration) {
                $selectedEnrollmentId = (int) $registration->enrollment_id;
            }
        }

        $methods = Payment::METHODS;
        $statuses = [Payment::STATUS_CONFIRMED, Payment::STATUS_PENDING];
        $types = Payment::TYPES;

        return view('admin.payment.create.index', compact(
            'enrollments',
            'methods',
            'statuses',
            'types',
            'selectedEnrollmentId',
            'selectedRegistrationId',
        ));
    }

    /**
     * Regista um novo pagamento, gera factura (e recibo se confirmado) e sincroniza matrículas.
     */
    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Localiza a inscrição e valida o vínculo opcional com uma matrícula do candidato
        $enrollment = Enrollment::with(['course', 'payments', 'registrations'])
            ->findOrFail($validated['enrollment_id']);

        $registration = $this->resolveTargetRegistration($enrollment, $validated['registration_id'] ?? null);
        if ($registration === false) {
            return back()
                ->withInput()
                ->withErrors(['registration_id' => 'A matrícula seleccionada não pertence a esta inscrição.']);
        }

        // Converte o montante para cêntimos inteiros e apura o saldo em dívida actual
        $paymentType = (string) $validated['payment_type'];
        $amountCents = Enrollment::toCents($validated['amount']);
        $amount = Enrollment::fromCents($amountCents);
        $remainingBalanceCents = $enrollment->remainingBalanceCents();

        // Para Propina do Curso: excedente sobre o saldo em dívida exige confirmação explícita (gera Saldo a Favor informativo).
        if ($paymentType === Payment::TYPE_TUITION && $amountCents > $remainingBalanceCents && ! $request->boolean('confirm_overpayment')) {
            $excessFormatted = $this->formatKz(Enrollment::fromCents($amountCents - $remainingBalanceCents));
            $balanceFormatted = $this->formatKz(Enrollment::fromCents($remainingBalanceCents));

            return back()
                ->withInput()
                ->withErrors([
                    'amount' => "O montante excede o saldo em dívida da propina ({$balanceFormatted} Kz) em {$excessFormatted} Kz. Marque a confirmação de excedente para registar como Saldo a Favor (crédito) ou seleccione uma categoria de taxa adicional.",
                ]);
        }

        // Prepara a referência, data contabilística e estado inicial do pagamento
        $reference = trim((string) ($validated['reference'] ?? '')) ?: Payment::generateReference();
        $paymentDate = Carbon::parse($validated['payment_date']);
        $isConfirmed = $validated['status'] === Payment::STATUS_CONFIRMED;
        $userId = $request->user()?->id;

        // Cria o pagamento em transacção (gerando factura e recibo) e sincroniza inscrição/matrícula
        [$payment, $syncResult] = DB::transaction(function () use (
            $validated,
            $enrollment,
            $registration,
            $paymentType,
            $amount,
            $reference,
            $paymentDate,
            $isConfirmed,
            $userId
        ): array {
            $year = (int) $paymentDate->format('Y');

            $payment = Payment::create([
                'invoice_number' => Payment::generateInvoiceNumber($year),
                'receipt_number' => $isConfirmed ? Payment::generateReceiptNumber($year) : null,
                'reference' => $reference,
                'enrollment_id' => $enrollment->id,
                'registration_id' => $registration?->id,
                'payment_type' => $paymentType,
                'description' => $validated['description'] ?? null,
                'amount' => $amount,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $paymentDate->toDateString(),
                'paid_at' => $isConfirmed ? now() : null,
                'confirmed_by' => $isConfirmed ? $userId : null,
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $syncResult = $this->syncService->syncAfterPaymentChange($enrollment, $registration);

            return [$payment, $syncResult];
        });

        // Regista o lançamento financeiro no log de auditoria e compõe a mensagem de feedback
        $amountFormatted = $this->formatKz((float) $payment->amount);
        $this->activityLogger->log(
            action: 'payment.created',
            module: ActivityLog::MODULE_PAYMENTS,
            description: "Registou o pagamento {$payment->invoice_number} ({$paymentType}) para {$enrollment->name} no valor de {$amountFormatted} Kz ({$payment->status}).",
            subject: $payment,
            subjectLabel: $payment->invoice_number,
            properties: ['amount' => (float) $payment->amount, 'status' => $payment->status, 'payment_type' => $paymentType],
        );

        $message = "Pagamento registado e factura {$payment->invoice_number} gerada com sucesso.";
        if ($payment->hasReceipt()) {
            $message .= " Recibo {$payment->receipt_number} emitido.";
        }
        if ($syncResult['confirmed_registrations'] > 0) {
            $message .= ' A matrícula associada foi confirmada automaticamente.';
        }

        return redirect()->route('payment.show', $payment->id)
            ->with('success', $message);
    }

    /**
     * Apresenta os detalhes do pagamento, conta corrente do candidato e histórico documental.
     */
    public function show(int $id): View
    {
        $payment = $this->loadPaymentWithDocuments($id, includeEnrollmentRegistrations: true);

        return view('admin.payment.details.index', compact('payment'));
    }

    /**
     * Renderiza a Factura (ou Factura Pró-Forma / Anulada) formatada em A4 para impressão.
     */
    public function invoice(int $id): View
    {
        $payment = $this->loadPaymentWithDocuments($id);

        return view('admin.payment.invoice.index', compact('payment'));
    }

    /**
     * Renderiza o Recibo oficial A4 (disponível apenas após confirmação do pagamento).
     */
    public function receipt(int $id): View|RedirectResponse
    {
        $payment = $this->loadPaymentWithDocuments($id);

        // Bloqueia emissão de recibo para pagamentos pendentes ou sem recibo emitido
        if ($payment->isPending() || (! $payment->isConfirmed() && ! $payment->hasReceipt())) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'O recibo só pode ser emitido após a confirmação do pagamento da factura.');
        }

        // Garante emissão de número de recibo em registos confirmados antigos e contabiliza reimpressões ("2.ª via").
        DB::transaction(function () use ($payment): void {
            if (! $payment->hasReceipt()) {
                $year = $payment->paid_at ? (int) $payment->paid_at->format('Y') : (int) now()->format('Y');
                $payment->receipt_number = Payment::generateReceiptNumber($year);
            }
            $payment->receipt_print_count = ((int) $payment->receipt_print_count) + 1;
            $payment->save();
        });

        $isDuplicateCopy = $payment->receipt_print_count > 1;

        return view('admin.payment.receipt.index', compact('payment', 'isDuplicateCopy'));
    }

    /**
     * Exibe o formulário de edição para pagamentos ainda no estado `Pendente`.
     */
    public function edit(int $id): View|RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'enrollment.payments', 'registration.room'])
            ->findOrFail($id);

        // Impede edição caso o pagamento já tenha sido confirmado ou anulado
        if ($payment->isConfirmed() || $payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Um pagamento confirmado ou anulado é imutável e não pode ser editado.');
        }

        $methods = Payment::METHODS;
        $statuses = Payment::STATUSES;
        $types = Payment::TYPES;

        return view('admin.payment.edit.index', compact('payment', 'methods', 'statuses', 'types'));
    }

    /**
     * Actualiza um pagamento pendente e sincroniza o estado da inscrição e matrícula associadas.
     */
    public function update(UpdatePaymentRequest $request, int $id): RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'enrollment.payments', 'registration'])
            ->findOrFail($id);

        // Garante imutabilidade de lançamentos já confirmados ou anulados
        if ($payment->isConfirmed() || $payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Um pagamento confirmado ou anulado é imutável e não pode ser editado.')
                ->withErrors(['status' => 'Um pagamento confirmado ou anulado é imutável e não pode ser editado.']);
        }

        $validated = $request->validated();
        $enrollment = $payment->enrollment;
        $paymentType = (string) $validated['payment_type'];
        $newAmountCents = Enrollment::toCents($validated['amount']);
        $newAmount = Enrollment::fromCents($newAmountCents);

        // Valida excedente de propina considerando apenas os outros pagamentos confirmados
        if ($paymentType === Payment::TYPE_TUITION) {
            $otherTuitionCents = $this->sumOtherConfirmedTuitionCents($enrollment, $payment->id);
            $maxAllowedCents = max(0, $enrollment->netCourseFeeCents() - $otherTuitionCents);

            if ($newAmountCents > $maxAllowedCents && ! $request->boolean('confirm_overpayment')) {
                $availableFormatted = $this->formatKz(Enrollment::fromCents($maxAllowedCents));

                return back()
                    ->withInput()
                    ->withErrors([
                        'amount' => "O valor informado excede o saldo disponível da propina ({$availableFormatted} Kz). Confirme o excedente para registar como Saldo a Favor (crédito).",
                    ]);
            }
        }

        $isNowConfirmed = $validated['status'] === Payment::STATUS_CONFIRMED;
        $userId = $request->user()?->id;

        // Actualiza os dados em transacção, gerando número de recibo se confirmado, e sincroniza matrícula
        $syncResult = DB::transaction(function () use ($payment, $validated, $paymentType, $newAmount, $isNowConfirmed, $userId): array {
            $receiptNumber = $payment->receipt_number;
            if ($isNowConfirmed && empty($receiptNumber)) {
                $receiptNumber = Payment::generateReceiptNumber((int) Carbon::parse($validated['payment_date'])->format('Y'));
            }

            $payment->update([
                'payment_type' => $paymentType,
                'description' => $validated['description'] ?? null,
                'amount' => $newAmount,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'],
                'reference' => trim($validated['reference']),
                'status' => $validated['status'],
                'paid_at' => $isNowConfirmed ? ($payment->paid_at ?? now()) : null,
                'confirmed_by' => $isNowConfirmed ? ($payment->confirmed_by ?? $userId) : null,
                'receipt_number' => $receiptNumber,
                'notes' => $validated['notes'] ?? null,
            ]);

            return $this->syncService->syncAfterPaymentChange($payment->enrollment, $payment->registration);
        });

        $amountFormatted = $this->formatKz((float) $payment->amount);
        $this->activityLogger->log(
            action: 'payment.updated',
            module: ActivityLog::MODULE_PAYMENTS,
            description: "Actualizou o pagamento {$payment->invoice_number} de {$enrollment->name} ({$amountFormatted} Kz, {$payment->status}).",
            subject: $payment,
            subjectLabel: $payment->invoice_number,
            properties: ['amount' => (float) $payment->amount, 'status' => $payment->status],
        );

        $message = "Pagamento {$payment->invoice_number} actualizado com sucesso.";
        if ($payment->hasReceipt() && $isNowConfirmed) {
            $message .= " Recibo {$payment->receipt_number} emitido.";
        }
        if ($syncResult['confirmed_registrations'] > 0) {
            $message .= ' Matrícula confirmada automaticamente.';
        }

        return redirect()->route('payment.show', $payment->id)
            ->with('success', $message);
    }

    /**
     * Confirma directamente um pagamento pendente, emite o recibo oficial e valida a matrícula.
     */
    public function confirm(Request $request, int $id): RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'registration'])->findOrFail($id);

        // Impede confirmar pagamentos anulados ou já validados anteriormente
        if ($payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Não é possível confirmar um pagamento anulado.');
        }

        if ($payment->isConfirmed()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('success', 'Este pagamento já se encontra confirmado.');
        }

        $userId = $request->user()?->id;

        // Emite o recibo, actualiza o estado para Confirmado e sincroniza a matrícula
        $syncResult = DB::transaction(function () use ($payment, $userId): array {
            $receiptNumber = $payment->receipt_number
                ?: Payment::generateReceiptNumber((int) now()->format('Y'));

            $payment->update([
                'status' => Payment::STATUS_CONFIRMED,
                'paid_at' => now(),
                'confirmed_by' => $userId,
                'receipt_number' => $receiptNumber,
                'cancellation_reason' => null,
            ]);

            return $this->syncService->syncAfterPaymentChange($payment->enrollment, $payment->registration);
        });

        // Regista a confirmação e emissão de recibo na auditoria
        $amountFormatted = $this->formatKz((float) $payment->amount);
        $this->activityLogger->log(
            action: 'payment.confirmed',
            module: ActivityLog::MODULE_PAYMENTS,
            description: "Confirmou o pagamento {$payment->invoice_number} ({$amountFormatted} Kz) e emitiu o recibo {$payment->receipt_number}.",
            subject: $payment,
            subjectLabel: $payment->invoice_number,
            properties: ['receipt_number' => $payment->receipt_number, 'amount' => (float) $payment->amount],
        );

        $message = "Pagamento confirmado ({$payment->invoice_number}) e recibo {$payment->receipt_number} emitido.";
        if ($syncResult['confirmed_registrations'] > 0) {
            $message .= ' A matrícula foi confirmada automaticamente!';
        }

        return redirect()->route('payment.show', $payment->id)
            ->with('success', $message);
    }

    /**
     * Anula um pagamento (Pendente ou Confirmado) com motivo obrigatório, preservando numeração e histórico.
     */
    public function annul(AnnulPaymentRequest $request, int $id): RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'enrollment.payments', 'registration'])->findOrFail($id);

        // Evita re-anular pagamentos que já estejam anulados
        if ($payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Este pagamento já se encontra anulado.');
        }

        $validated = $request->validated();
        $userId = $request->user()?->id;

        // Marca o pagamento como Anulado, guarda motivo/autor e reavalia o saldo e matrícula
        $syncResult = DB::transaction(function () use ($payment, $validated, $userId): array {
            $payment->update([
                'status' => Payment::STATUS_CANCELED,
                'cancellation_reason' => trim($validated['cancellation_reason']),
                'annulled_by' => $userId,
                'annulled_at' => now(),
            ]);

            return $this->syncService->syncAfterPaymentChange($payment->enrollment, $payment->registration);
        });

        // Regista a anulação e o motivo na trilha de auditoria
        $this->activityLogger->log(
            action: 'payment.annulled',
            module: ActivityLog::MODULE_PAYMENTS,
            description: "Anulou o pagamento {$payment->invoice_number}. Motivo: ".trim($validated['cancellation_reason']),
            subject: $payment,
            subjectLabel: $payment->invoice_number,
            properties: ['reason' => trim($validated['cancellation_reason'])],
        );

        $message = "Pagamento {$payment->invoice_number} anulado com sucesso.";
        if ($syncResult['reverted_registrations'] > 0) {
            $message .= ' A matrícula associada regressou ao estado Pendente.';
        }

        return redirect()->route('payment.show', $payment->id)
            ->with('success', $message);
    }

    /**
     * Elimina logicamente (SoftDelete) um pagamento pendente (confirmados ou anulados são imutáveis).
     */
    public function destroy(int $id): RedirectResponse
    {
        $payment = Payment::findOrFail($id);

        // Garante que apenas pagamentos pendentes podem ser eliminados
        if ($payment->isConfirmed() || $payment->isCanceled()) {
            return redirect()->route('payment.index')
                ->with('error', 'Não é possível eliminar um pagamento confirmado ou anulado.');
        }

        // Executa a eliminação lógica e grava o evento na auditoria
        $invoiceNumber = $payment->invoice_number;
        $payment->delete();

        $this->activityLogger->log(
            action: 'payment.deleted',
            module: ActivityLog::MODULE_PAYMENTS,
            description: "Eliminou o pagamento {$invoiceNumber}.",
            subject: $payment,
            subjectLabel: $invoiceNumber,
        );

        return redirect()->route('payment.index')
            ->with('success', 'Registo de pagamento eliminado com sucesso.');
    }

    /**
     * Carrega o pagamento com todas as relações necessárias para detalhes, factura ou recibo.
     */
    private function loadPaymentWithDocuments(int $id, bool $includeEnrollmentRegistrations = false): Payment
    {
        $relations = [
            'enrollment.course',
            'enrollment.payments',
            'registration.room.course',
            'registration.room.teacher',
            'registration.room.classroom',
            'confirmedBy',
            'annulledBy',
        ];

        if ($includeEnrollmentRegistrations) {
            $relations[] = 'enrollment.registrations.room';
        }

        return Payment::with($relations)->findOrFail($id);
    }

    /**
     * Resolve a matrícula a associar ao pagamento; devolve `false` se o ID informado não pertencer à inscrição.
     */
    private function resolveTargetRegistration(Enrollment $enrollment, mixed $registrationId): Registration|null|false
    {
        if (! empty($registrationId)) {
            $registration = Registration::findOrFail((int) $registrationId);

            return (int) $registration->enrollment_id === (int) $enrollment->id
                ? $registration
                : false;
        }

        return $enrollment->registrations
            ->whereIn('status', [Registration::STATUS_PENDING, Registration::STATUS_ACTIVE])
            ->sortByDesc('id')
            ->first();
    }

    /**
     * Soma em cêntimos as propinas já confirmadas noutras facturas da mesma inscrição.
     */
    private function sumOtherConfirmedTuitionCents(Enrollment $enrollment, int $ignorePaymentId): int
    {
        $totalCents = 0;

        foreach ($enrollment->payments->where('id', '!=', $ignorePaymentId)->where('status', Payment::STATUS_CONFIRMED) as $otherPayment) {
            if ($otherPayment->isTuition()) {
                $totalCents += Enrollment::toCents($otherPayment->amount);
            }
        }

        return $totalCents;
    }

    /**
     * Formata valores numéricos em Kwanzas no padrão português (`12.500,00`).
     */
    private function formatKz(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }
}
