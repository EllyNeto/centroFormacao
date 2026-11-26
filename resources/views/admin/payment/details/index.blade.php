{{--
    Vista: Detalhes do Pagamento e Factura (admin/payment/details/index.blade.php)
    Descrição: Exibe o recibo/factura detalhado, carimbo de estado, situação financeira da inscrição,
               estado da matrícula associada, botão de confirmação rápida (se Pendente), impressão A4
               e formulário de anulação com motivo obrigatório.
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
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="card-title mb-0">{{ $payment->invoiceTitle() }}: {{ $payment->invoice_number }}</h4>
                        <span class="badge light {{ $payment->statusBadgeClass() }}">{{ $payment->status }}</span>
                    </div>
                    <p class="m-0 subtitle text-muted">Referência: {{ $payment->reference }} &bull; Código: {{ $payment->formattedCode() }}</p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('payment.invoice', $payment->id) }}" target="_blank" class="btn btn-primary btn-sm" aria-label="Imprimir factura">
                        <i class="fa fa-print me-1"></i> Imprimir
                    </a>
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

        {{-- Cartão Visual da Factura-Recibo --}}
        <div class="receipt-container mb-4">
            <div class="receipt-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <small class="text-uppercase opacity-75 d-block">Centro de Formação Profissional</small>
                    <h3 class="receipt-title mb-1">{{ $payment->invoiceTitle() }}</h3>
                    <small class="opacity-75">Emitido em {{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}</small>
                </div>
                <div class="text-md-end">
                    <div class="receipt-number mb-1">{{ $payment->invoice_number }}</div>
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
                            <small class="d-block text-muted mt-2">Confirmado em {{ $payment->paid_at->format('d/m/Y \à\s H:i') }}</small>
                        @endif
                    </div>
                </div>

                {{-- Montante em Destaque --}}
                <div class="receipt-amount-box">
                    <small class="text-muted text-uppercase font-w700 d-block mb-1">Montante da Factura</small>
                    <div class="receipt-amount-display">{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</div>
                    <small class="text-muted">Método: <strong>{{ $payment->payment_method }}</strong></small>
                </div>

                {{-- Situação Financeira e Matrícula --}}
                <div class="row g-3 mt-2">
                    <div class="col-md-6">
                        <h6 class="receipt-section-title">Situação Financeira da Inscrição</h6>
                        @if ($payment->enrollment)
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Valor do Curso:</span>
                                <strong>{{ number_format((float) ($payment->enrollment->course?->value ?? 0), 2, ',', '.') }} Kz</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Total Confirmado:</span>
                                <strong class="text-success">{{ number_format($payment->enrollment->confirmedPaymentsTotal(), 2, ',', '.') }} Kz</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Saldo em Dívida:</span>
                                <strong class="{{ $payment->enrollment->remainingBalance() > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($payment->enrollment->remainingBalance(), 2, ',', '.') }} Kz
                                </strong>
                            </div>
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
                                    <i class="fa fa-plus me-1"></i> Criar Matrícula Agora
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
            </div>
        </div>
    </div>
</div>
@endsection
