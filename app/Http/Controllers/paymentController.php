<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payment\AnnulPaymentRequest;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\PaymentEnrollmentSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controlador de Gestão de Pagamentos, Saldos, Facturas e Recibos (`paymentController`).
 */
class paymentController extends Controller
{
    public function __construct(
        private readonly PaymentEnrollmentSyncService $syncService,
    ) {}

    public function index(Request $request): View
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
            $query->where(function ($builder) use ($search): void {
                $builder->where('invoice_number', 'like', '%'.$search.'%')
                    ->orWhere('receipt_number', 'like', '%'.$search.'%')
                    ->orWhere('reference', 'like', '%'.$search.'%')
                    ->orWhereHas('enrollment', function ($enrollmentQuery) use ($search): void {
                        $enrollmentQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('number_of_identify', 'like', '%'.$search.'%');
                    });
            });
        }

        $payments = $query->paginate(10)->withQueryString();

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

    public function create(Request $request): View
    {
        $enrollments = Enrollment::with(['course', 'payments', 'registrations.room'])
            ->latest()
            ->get();

        $selectedEnrollmentId = $request->integer('enrollment_id') ?: null;
        $selectedRegistrationId = $request->integer('registration_id') ?: null;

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

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $enrollment = Enrollment::with(['course', 'payments', 'registrations'])
            ->findOrFail($validated['enrollment_id']);

        $registration = null;
        if (! empty($validated['registration_id'])) {
            $registration = Registration::findOrFail($validated['registration_id']);

            if ((int) $registration->enrollment_id !== (int) $enrollment->id) {
                return back()
                    ->withInput()
                    ->withErrors(['registration_id' => 'A matrícula seleccionada não pertence a esta inscrição.']);
            }
        } else {
            $registration = $enrollment->registrations
                ->whereIn('status', [Registration::STATUS_PENDING, Registration::STATUS_ACTIVE])
                ->sortByDesc('id')
                ->first();
        }

        $paymentType = (string) $validated['payment_type'];
        $isTuition = $paymentType === Payment::TYPE_TUITION;
        $amountCents = Enrollment::toCents($validated['amount']);
        $amount = Enrollment::fromCents($amountCents);
        $remainingBalanceCents = $enrollment->remainingBalanceCents();
        $confirmOverpayment = $request->boolean('confirm_overpayment');

        // Para Propina do Curso: excedente sobre o saldo em dívida exige confirmação explícita (gera Saldo a Favor informativo).
        if ($isTuition && $amountCents > $remainingBalanceCents && ! $confirmOverpayment) {
            $excessFormatted = number_format(Enrollment::fromCents($amountCents - $remainingBalanceCents), 2, ',', '.');
            $balanceFormatted = number_format(Enrollment::fromCents($remainingBalanceCents), 2, ',', '.');

            return back()
                ->withInput()
                ->withErrors([
                    'amount' => "O montante excede o saldo em dívida da propina ({$balanceFormatted} Kz) em {$excessFormatted} Kz. Marque a confirmação de excedente para registar como Saldo a Favor (crédito) ou seleccione uma categoria de taxa adicional.",
                ]);
        }

        $reference = trim((string) ($validated['reference'] ?? ''));
        if ($reference === '') {
            $reference = Payment::generateReference();
        }

        $paymentDate = Carbon::parse($validated['payment_date']);
        $isConfirmed = $validated['status'] === Payment::STATUS_CONFIRMED;
        $userId = $request->user()?->id;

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

    public function show(int $id): View
    {
        $payment = Payment::with([
            'enrollment.course',
            'enrollment.payments',
            'enrollment.registrations.room',
            'registration.room.course',
            'registration.room.teacher',
            'registration.room.classroom',
            'confirmedBy',
            'annulledBy',
        ])->findOrFail($id);

        return view('admin.payment.details.index', compact('payment'));
    }

    public function invoice(int $id): View
    {
        $payment = Payment::with([
            'enrollment.course',
            'enrollment.payments',
            'registration.room.course',
            'registration.room.teacher',
            'registration.room.classroom',
            'confirmedBy',
            'annulledBy',
        ])->findOrFail($id);

        return view('admin.payment.invoice.index', compact('payment'));
    }

    /**
     * Renderiza o Recibo oficial A4 (disponível apenas após confirmação do pagamento).
     */
    public function receipt(int $id): View|RedirectResponse
    {
        $payment = Payment::with([
            'enrollment.course',
            'enrollment.payments',
            'registration.room.course',
            'registration.room.teacher',
            'registration.room.classroom',
            'confirmedBy',
            'annulledBy',
        ])->findOrFail($id);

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
        $types = Payment::TYPES;

        return view('admin.payment.edit.index', compact('payment', 'methods', 'statuses', 'types'));
    }

    public function update(UpdatePaymentRequest $request, int $id): RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'enrollment.payments', 'registration'])
            ->findOrFail($id);

        if ($payment->isConfirmed() || $payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Um pagamento confirmado ou anulado é imutável e não pode ser editado.')
                ->withErrors(['status' => 'Um pagamento confirmado ou anulado é imutável e não pode ser editado.']);
        }

        $validated = $request->validated();
        $enrollment = $payment->enrollment;
        $paymentType = (string) $validated['payment_type'];
        $isTuition = $paymentType === Payment::TYPE_TUITION;
        $newAmountCents = Enrollment::toCents($validated['amount']);
        $newAmount = Enrollment::fromCents($newAmountCents);

        if ($isTuition) {
            $otherConfirmedTuitionCents = 0;
            foreach ($enrollment->payments->where('id', '!=', $payment->id)->where('status', Payment::STATUS_CONFIRMED) as $otherPayment) {
                if ($otherPayment->isTuition()) {
                    $otherConfirmedTuitionCents += Enrollment::toCents($otherPayment->amount);
                }
            }

            $netFeeCents = $enrollment->netCourseFeeCents();
            $maxAllowedCents = max(0, $netFeeCents - $otherConfirmedTuitionCents);

            if ($newAmountCents > $maxAllowedCents && ! $request->boolean('confirm_overpayment')) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'amount' => 'O valor informado excede o saldo disponível da propina ('.number_format(Enrollment::fromCents($maxAllowedCents), 2, ',', '.').' Kz). Confirme o excedente para registar como Saldo a Favor (crédito).',
                    ]);
            }
        }

        $isNowConfirmed = $validated['status'] === Payment::STATUS_CONFIRMED;
        $userId = $request->user()?->id;

        $syncResult = DB::transaction(function () use ($payment, $validated, $paymentType, $newAmount, $isNowConfirmed, $userId): array {
            $paidAt = $payment->paid_at;
            $receiptNumber = $payment->receipt_number;
            $confirmedBy = $payment->confirmed_by;

            if ($isNowConfirmed) {
                $paidAt = $paidAt ?? now();
                $confirmedBy = $confirmedBy ?? $userId;
                if (empty($receiptNumber)) {
                    $receiptNumber = Payment::generateReceiptNumber((int) Carbon::parse($validated['payment_date'])->format('Y'));
                }
            } else {
                $paidAt = null;
                $confirmedBy = null;
            }

            $payment->update([
                'payment_type' => $paymentType,
                'description' => $validated['description'] ?? null,
                'amount' => $newAmount,
                'payment_method' => $validated['payment_method'],
                'payment_date' => $validated['payment_date'],
                'reference' => trim($validated['reference']),
                'status' => $validated['status'],
                'paid_at' => $paidAt,
                'confirmed_by' => $confirmedBy,
                'receipt_number' => $receiptNumber,
                'notes' => $validated['notes'] ?? null,
            ]);

            return $this->syncService->syncAfterPaymentChange($payment->enrollment, $payment->registration);
        });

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

    public function confirm(Request $request, int $id): RedirectResponse
    {
        $payment = Payment::with(['enrollment.course', 'registration'])->findOrFail($id);

        if ($payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Não é possível confirmar um pagamento anulado.');
        }

        if ($payment->isConfirmed()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('success', 'Este pagamento já se encontra confirmado.');
        }

        $userId = $request->user()?->id;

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

        if ($payment->isCanceled()) {
            return redirect()->route('payment.show', $payment->id)
                ->with('error', 'Este pagamento já se encontra anulado.');
        }

        $validated = $request->validated();
        $userId = $request->user()?->id;

        $syncResult = DB::transaction(function () use ($payment, $validated, $userId): array {
            $payment->update([
                'status' => Payment::STATUS_CANCELED,
                'cancellation_reason' => trim($validated['cancellation_reason']),
                'annulled_by' => $userId,
                'annulled_at' => now(),
            ]);

            return $this->syncService->syncAfterPaymentChange($payment->enrollment, $payment->registration);
        });

        $message = "Pagamento {$payment->invoice_number} anulado com sucesso.";
        if ($syncResult['reverted_registrations'] > 0) {
            $message .= ' A matrícula associada regressou ao estado Pendente.';
        }

        return redirect()->route('payment.show', $payment->id)
            ->with('success', $message);
    }

    public function destroy(int $id): RedirectResponse
    {
        $payment = Payment::findOrFail($id);

        if ($payment->isConfirmed() || $payment->isCanceled()) {
            return redirect()->route('payment.index')
                ->with('error', 'Não é possível eliminar um pagamento confirmado ou anulado.');
        }

        $payment->delete();

        return redirect()->route('payment.index')
            ->with('success', 'Registo de pagamento eliminado com sucesso.');
    }
}
