{{--
    Vista: Detalhes do Pagamento, Factura, Recibo e Conta Corrente (admin/payment/details/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Detalhes do Pagamento')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4 no-print">
                <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4 no-print">
                <i class="fa fa-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-4 no-print">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        {{-- Barra de Acções --}}
        <div class="card mb-4 no-print">
            <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h4 class="card-title mb-0">{{ $payment->invoiceTitle() }}: {{ $payment->invoice_number }}</h4>
                        @if ($payment->hasReceipt())
                            <span class="badge light badge-info font-w600">Recibo: {{ $payment->receipt_number }}</span>
                        @endif
                        <span class="badge light {{ $payment->statusBadgeClass() }}">{{ $payment->status }}</span>
                    </div>
                    <p class="m-0 subtitle text-muted">
                        Referência: {{ $payment->reference }} &bull; Categoria: {{ $payment->payment_type ?: \App\Models\Payment::TYPE_TUITION }} &bull; Código: {{ $payment->formattedCode() }}
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('payment.invoice', $payment->id) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-primary btn-sm" aria-label="Imprimir factura">
                        <i class="fa fa-file-text-o me-1"></i> Factura
                    </a>
                    @if ($payment->isConfirmed() || $payment->hasReceipt())
                        <a href="{{ route('payment.receipt', $payment->id) }}" target="_blank" data-no-pjax="true" class="btn btn-primary btn-sm" aria-label="Imprimir recibo">
                            <i class="fa fa-print me-1"></i> Recibo
                        </a>
                    @endif
                    @if (Auth::user()?->canEdit() && $payment->isPending())
                        <form action="{{ route('payment.confirm', $payment->id) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm" aria-label="Confirmar pagamento">
                                <i class="fa fa-check me-1"></i> Confirmar
                            </button>
                        </form>
                        <a href="{{ route('payment.edit', $payment->id) }}" class="btn btn-warning btn-sm text-white" aria-label="Editar">
                            <i class="fa fa-edit me-1"></i><span class="d-none d-sm-inline"> Editar</span>
                        </a>
                    @endif
                    <a href="{{ route('payment.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="Voltar">
                        <i class="fa fa-arrow-left me-1"></i><span class="d-none d-sm-inline"> Voltar</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Cartão Visual do Documento --}}
        <div class="receipt-container mb-4">
            <div class="receipt-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <small class="text-uppercase opacity-75 d-block">Centro de Formação Profissional</small>
                    <h3 class="receipt-title mb-1">{{ $payment->invoiceTitle() }}</h3>
                    <small class="opacity-75">
                        Emitido em {{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}
                        &bull; {{ $payment->payment_type ?: \App\Models\Payment::TYPE_TUITION }}
                    </small>
                </div>
                <div class="text-md-end">
                    <div class="receipt-number mb-1">{{ $payment->invoice_number }}</div>
                    @if ($payment->hasReceipt())
                        <div class="small opacity-90 fw-semibold">Recibo: {{ $payment->receipt_number }}</div>
                    @endif
                    <div class="small opacity-75">Ref: {{ $payment->reference }}</div>
                </div>
            </div>

            <div class="receipt-body">
                {{-- Estado & Carimbo --}}
                <div class="row align-items-center mb-4">
                    <div class="col-md-7">
                        <h6 class="receipt-section-title">Dados do Formando / Candidato</h6>
                        @if ($payment->enrollment)
                            <p class="mb-1">
                                <strong>Nome:</strong>
                                <a href="{{ route('enrollment.show', $payment->enrollment->id) }}" class="text-primary font-w600">
                                    {{ $payment->enrollment->name }}
                                </a>
                            </p>
                            <p class="mb-1"><strong>BI / Identificação:</strong> {{ $payment->enrollment->number_of_identify }}</p>
                            <p class="mb-1"><strong>Telefone / Email:</strong> {{ $payment->enrollment->phone }} &bull; {{ $payment->enrollment->email }}</p>
                            <p class="mb-0"><strong>Curso:</strong> {{ $payment->enrollment->course->name ?? 'N/A' }}</p>
                        @endif
                    </div>
                    <div class="col-md-5 text-md-end mt-3 mt-md-0">
                        @php
                            $stampClass = match ($payment->status) {
                                \App\Models\Payment::STATUS_CONFIRMED => 'receipt-stamp-confirmed',
                                \App\Models\Payment::STATUS_CANCELED => 'receipt-stamp-canceled',
                                default => 'receipt-stamp-pending',
                            };
                        @endphp
                        <span class="receipt-stamp {{ $stampClass }}">
                            {{ $payment->status }}
                        </span>
                        @if ($payment->paid_at)
                            <small class="d-block text-muted mt-2">
                                Confirmado em {{ $payment->paid_at->format('d/m/Y \à\s H:i') }}
                                @if ($payment->confirmedBy)
                                    por {{ $payment->confirmedBy->name }}
                                @endif
                            </small>
                        @endif
                        @if ($payment->isCanceled() && $payment->annulled_at)
                            <small class="d-block text-danger mt-1">
                                Anulado em {{ $payment->annulled_at->format('d/m/Y \à\s H:i') }}
                                @if ($payment->annulledBy)
                                    por {{ $payment->annulledBy->name }}
                                @endif
                            </small>
                        @endif
                    </div>
                </div>

                @if ($payment->isCanceled())
                    <div class="alert alert-danger mb-4">
                        <strong>Motivo da Anulação:</strong> {{ $payment->cancellation_reason ?: 'Não especificado.' }}
                    </div>
                @endif

                {{-- Montante em Destaque --}}
                <div class="receipt-amount-box">
                    <small class="text-muted text-uppercase font-w700 d-block mb-1">{{ $payment->itemLabel() }}</small>
                    <div class="receipt-amount-display">{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</div>
                    <small class="text-muted d-block"><em>{{ ucfirst($payment->amountInWords()) }}</em></small>
                    <small class="text-muted">Método: <strong>{{ $payment->payment_method }}</strong></small>
                </div>

                {{-- Conta Corrente e Matrícula --}}
                <div class="row g-3 mt-2">
                    <div class="col-md-6">
                        <h6 class="receipt-section-title">Conta Corrente da Inscrição</h6>
                        @if ($payment->enrollment)
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Valor Contratado:</span>
                                <strong>{{ number_format($payment->enrollment->effectiveCourseFee(), 2, ',', '.') }} Kz</strong>
                            </div>
                            @if ($payment->enrollment->effectiveDiscountAmount() > 0)
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Desconto:</span>
                                    <strong class="text-info">- {{ number_format($payment->enrollment->effectiveDiscountAmount(), 2, ',', '.') }} Kz</strong>
                                </div>
                            @endif
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Propina Confirmada:</span>
                                <strong class="text-success">{{ number_format($payment->enrollment->confirmedTuitionPaymentsTotal(), 2, ',', '.') }} Kz</strong>
                            </div>
                            @if ($payment->enrollment->confirmedExtraPaymentsTotal() > 0)
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Taxas Adicionais:</span>
                                    <strong>{{ number_format($payment->enrollment->confirmedExtraPaymentsTotal(), 2, ',', '.') }} Kz</strong>
                                </div>
                            @endif
                            <div class="d-flex justify-content-between pt-1 border-top">
                                <span class="text-muted font-w600">Saldo em Dívida:</span>
                                <strong class="{{ $payment->enrollment->remainingBalance() > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($payment->enrollment->remainingBalance(), 2, ',', '.') }} Kz
                                </strong>
                            </div>
                            @if ($payment->enrollment->creditBalance() > 0)
                                <div class="d-flex justify-content-between mt-1">
                                    <span class="text-success font-w600">Saldo a Favor (Crédito):</span>
                                    <strong class="text-success">{{ number_format($payment->enrollment->creditBalance(), 2, ',', '.') }} Kz</strong>
                                </div>
                            @endif
                        @endif
                    </div>

                    <div class="col-md-6">
                        <h6 class="receipt-section-title">Estado da Matrícula</h6>
                        @if ($payment->registration)
                            <p class="mb-1">
                                <strong>Matrícula:</strong>
                                <a href="{{ route('registration.show', $payment->registration->id) }}" class="badge light badge-primary text-decoration-none">
                                    {{ $payment->registration->formattedCode() }}
                                </a>
                            </p>
                            @if ($payment->registration->student_number)
                                <p class="mb-1">
                                    <strong>Nº Estudante:</strong>
                                    <span class="badge light badge-success font-w600">{{ $payment->registration->student_number }}</span>
                                </p>
                            @endif
                            <p class="mb-1"><strong>Turma:</strong> {{ $payment->registration->room->name ?? 'N/A' }}</p>
                            <p class="mb-0">
                                <strong>Estado:</strong>
                                <span class="badge light {{ $payment->registration->statusBadgeClass() }}">{{ $payment->registration->status }}</span>
                            </p>
                        @else
                            <p class="text-muted mb-2">Nenhuma matrícula vinculada a este pagamento.</p>
                            @if (Auth::user()?->canEdit() && $payment->enrollment)
                                <a href="{{ route('registration.create', ['enrollment_id' => $payment->enrollment->id]) }}" class="btn btn-outline-primary btn-xs">
                                    <i class="fa fa-plus me-1"></i> Registar Matrícula Agora
                                </a>
                            @endif
                        @endif
                    </div>
                </div>

                @if ($payment->notes)
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="receipt-section-title">Observações</h6>
                        <p class="mb-0">{{ $payment->notes }}</p>
                    </div>
                @endif

                <div class="mt-4 pt-3 border-top text-muted small">
                    <i class="fa fa-info-circle me-1"></i>{{ \App\Models\Payment::INTERNAL_DOCUMENT_DISCLAIMER }}
                </div>
            </div>
        </div>

        {{-- Anulação Auditada (apenas para Admin/Editor quando não anulado) --}}
        @if (Auth::user()?->canEdit() && ! $payment->isCanceled())
            <div class="card border-danger no-print">
                <div class="card-header px-4 py-3 border-bottom">
                    <h5 class="card-title mb-0 text-danger">
                        <i class="fa fa-ban me-2"></i>Anular Pagamento (Auditoria Contabilística)
                    </h5>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted small mb-3">
                        Pagamentos confirmados são imutáveis. Caso exista erro contabilístico ou estorno bancário, anule o registo indicando o motivo obrigatório. Os números <strong>{{ $payment->invoice_number }}</strong>{{ $payment->hasReceipt() ? ' e ' . $payment->receipt_number : '' }} permanecem reservados no histórico.
                    </p>
                    <form action="{{ route('payment.annul', $payment->id) }}" method="POST" class="row g-3 align-items-end">
                        @csrf
                        <div class="col-md-9">
                            <label for="cancellation_reason" class="form-label font-w600">Motivo da Anulação <span class="text-danger">*</span></label>
                            <input type="text" name="cancellation_reason" id="cancellation_reason" class="form-control @error('cancellation_reason') is-invalid @enderror" value="{{ old('cancellation_reason') }}" placeholder="Ex.: Comprovativo duplicado / Estorno bancário confirmado" required minlength="5" maxlength="1000">
                            @error('cancellation_reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="fa fa-ban me-1"></i> Confirmar Anulação
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
