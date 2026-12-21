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
use App\Services\EmailNotificationService;
use App\Services\PaymentEnrollmentSyncService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * Injecta os serviços de sincronização financeira, auditoria e disparo de emails.
     */
    public function __construct(
        private readonly PaymentEnrollmentSyncService $syncService,
        private readonly ActivityLogger $activityLogger,
        private readonly EmailNotificationService $emailService,
    ) {}

    /**
     * Lista os pagamentos registados com filtros por estado, método, tipo e pesquisa livre.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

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

        return view('admin.payment.list.index', [
            'payments' => $payments,
            'totalConfirmedAmount' => $totalConfirmedAmount,
            'confirmedCount' => $confirmedCount,
            'pendingAmount' => $pendingAmount,
            'pendingCount' => $pendingCount,
            'totalCount' => $totalCount,
            'methods' => $methods,
            'statuses' => $statuses,
            'types' => $types,
            'statusFilter' => $filters['status'],
            'methodFilter' => $filters['payment_method'],
            'typeFilter' => $filters['payment_type'],
            'search' => $filters['search'],
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 dos pagamentos respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $payments = $query->get();

        $confirmedPayments = $payments->filter(static fn (Payment $p): bool => $p->isConfirmed());
        $pendingPayments = $payments->filter(static fn (Payment $p): bool => $p->isPending());
        $canceledPayments = $payments->filter(static fn (Payment $p): bool => $p->isCanceled());

        $totals = [
            'count' => $payments->count(),
            'confirmed_count' => $confirmedPayments->count(),
            'confirmed_amount' => (float) $confirmedPayments->sum('amount'),
            'pending_count' => $pendingPayments->count(),
            'pending_amount' => (float) $pendingPayments->sum('amount'),
            'canceled_count' => $canceledPayments->count(),
            'canceled_amount' => (float) $canceledPayments->sum('amount'),
        ];

        $methodStats = $payments
            ->groupBy(static fn (Payment $p): string => $p->payment_method ?: 'Outro')
            ->map(static function ($group, string $method): array {
                $confirmed = $group->filter(static fn (Payment $p): bool => $p->isConfirmed());

                return [
                    'method' => $method,
                    'total_count' => $group->count(),
                    'confirmed_count' => $confirmed->count(),
                    'confirmed_amount' => (float) $confirmed->sum('amount'),
                ];
            })
            ->sortByDesc('confirmed_amount')
            ->values();

        $typeStats = $payments
            ->groupBy(static fn (Payment $p): string => $p->payment_type ?: Payment::TYPE_TUITION)
            ->map(static function ($group, string $type): array {
                $confirmed = $group->filter(static fn (Payment $p): bool => $p->isConfirmed());

                return [
                    'type' => $type,
                    'total_count' => $group->count(),
                    'confirmed_count' => $confirmed->count(),
                    'confirmed_amount' => (float) $confirmed->sum('amount'),
                ];
            })
            ->sortByDesc('confirmed_amount')
            ->values();

        return view('admin.payment.report.print', compact(
            'payments',
            'filters',
            'totals',
            'methodStats',
            'typeStats',
        ));
    }

    /**
     * Exporta o relatório de pagamentos filtrados em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $payments = $query->get();
        $filename = 'relatorio-pagamentos-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($payments): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Factura',
                'Recibo',
                'Referência',
                'Candidato',
                'BI',
                'Curso',
                'Matrícula',
                'Tipo',
                'Método',
                'Data',
                'Montante (Kz)',
                'Estado',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($payments as $payment) {
                fputcsv($handle, [
                    $sanitizeCsv($payment->invoice_number),
                    $sanitizeCsv($payment->receipt_number ?: '-'),
                    $sanitizeCsv($payment->reference ?: '-'),
                    $sanitizeCsv($payment->enrollment->name ?? 'N/A'),
                    $sanitizeCsv($payment->enrollment->number_of_identify ?? '-'),
                    $sanitizeCsv($payment->enrollment->course->name ?? 'N/A'),
                    $sanitizeCsv($payment->registration ? $payment->registration->formattedCode() : '-'),
                    $sanitizeCsv($payment->payment_type ?: Payment::TYPE_TUITION),
                    $sanitizeCsv($payment->payment_method),
                    $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-',
                    number_format((float) $payment->amount, 2, ',', '.'),
                    $sanitizeCsv($payment->status),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de pagamentos partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<Payment>, 1: array{status: string, payment_method: string, payment_type: string, search: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $statusFilter = $request->string('status')->toString();
        $methodFilter = $request->string('payment_method')->toString();
        $typeFilter = $request->string('payment_type')->toString();
        $search = trim($request->string('search')->toString());

        $query = Payment::with(['enrollment.course', 'registration.room'])
            ->latest('payment_date')
            ->latest('id');

        if ($statusFilter !== '' && in_array($statusFilter, Payment::ALL_STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        if ($methodFilter !== '' && in_array($methodFilter, Payment::METHODS, true)) {
            $query->where('payment_method', $methodFilter);
        }

        if ($typeFilter !== '' && in_array($typeFilter, Payment::TYPES, true)) {
            $query->where('payment_type', $typeFilter);
        }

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

        return [$query, [
            'status' => $statusFilter,
            'payment_method' => $methodFilter,
            'payment_type' => $typeFilter,
            'search' => $search,
        ]];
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
        $enrollmentsData = $this->formatEnrollmentsForSearch($enrollments);

        return view('admin.payment.create.index', compact(
            'enrollments',
            'enrollmentsData',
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

        // Normaliza o montante em cêntimos inteiros (eventual excedente de propina fica automaticamente como Saldo a Favor)
        $paymentType = (string) $validated['payment_type'];
        $amountCents = Enrollment::toCents($validated['amount']);
        $amount = Enrollment::fromCents($amountCents);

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

        if ($isConfirmed) {
            $this->emailService->sendPaymentConfirmed($payment);
        }

        foreach ($syncResult['confirmed_registration_models'] as $confirmedRegistration) {
            $this->emailService->sendRegistrationConfirmed($confirmedRegistration);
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

        if ($isNowConfirmed) {
            $this->emailService->sendPaymentConfirmed($payment);
        }

        foreach ($syncResult['confirmed_registration_models'] as $confirmedRegistration) {
            $this->emailService->sendRegistrationConfirmed($confirmedRegistration);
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

        $this->emailService->sendPaymentConfirmed($payment);

        foreach ($syncResult['confirmed_registration_models'] as $confirmedRegistration) {
            $this->emailService->sendRegistrationConfirmed($confirmedRegistration);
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
     * Formata valores numéricos em Kwanzas no padrão português (`12.500,00`).
     */
    private function formatKz(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }

    /**
     * Prepara os dados das inscrições para pesquisa instantânea no formulário de pagamento.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @return list<array{
     *     id: int,
     *     code: string,
     *     name: string,
     *     bi: string,
     *     phone: string,
     *     email: string,
     *     shift: string,
     *     course_name: string,
     *     balance: float,
     *     credit: float,
     *     registration_id: int|null
     * }>
     */
    private function formatEnrollmentsForSearch(Collection $enrollments): array
    {
        return $enrollments->map(static function (Enrollment $enrollment): array {
            $linkedRegistration = $enrollment->registrations
                ->whereIn('status', [Registration::STATUS_PENDING, Registration::STATUS_ACTIVE])
                ->sortByDesc('id')
                ->first();

            return [
                'id' => (int) $enrollment->id,
                'code' => $enrollment->formattedCode(),
                'name' => (string) $enrollment->name,
                'bi' => (string) ($enrollment->number_of_identify ?? ''),
                'phone' => (string) ($enrollment->phone ?? ''),
                'email' => (string) ($enrollment->email ?? ''),
                'shift' => (string) ($enrollment->shift ?? ''),
                'course_name' => (string) ($enrollment->course->name ?? 'Não atribuído'),
                'balance' => round($enrollment->remainingBalance(), 2),
                'credit' => round($enrollment->creditBalance(), 2),
                'registration_id' => $linkedRegistration ? (int) $linkedRegistration->id : null,
            ];
        })->values()->all();
    }
}
