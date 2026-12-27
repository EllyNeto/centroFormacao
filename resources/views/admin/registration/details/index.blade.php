{{--
    Vista: Detalhes da Matrícula (admin/registration/details/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Detalhes da Matrícula')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        {{-- Mensagens de feedback da sessão (confirmação, edição, etc.) --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4">
                <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4">
                <i class="fa fa-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    {{-- Cabeçalho com código da matrícula, estado financeiro e acções rápidas --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h4 class="card-title mb-0">Matrícula: {{ $registration->formattedCode() }}</h4>
                                @if ($registration->student_number)
                                    <span class="badge light badge-primary font-w700">
                                        Nº Estudante: {{ $registration->student_number }}
                                    </span>
                                @endif
                                <span class="badge light {{ $registration->statusBadgeClass() }}">
                                    {{ $registration->status }}
                                </span>
                                @if ($registration->enrollment)
                                    <span class="badge light {{ $registration->enrollment->paymentStatusBadgeClass() }}">
                                        {{ $registration->enrollment->paymentStatusLabel() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if (Auth::user()?->canEdit())
                                @if (! $registration->hasConfirmedPayment())
                                    <a href="{{ route('payment.create', ['enrollment_id' => $registration->enrollment_id, 'registration_id' => $registration->id]) }}" class="btn btn-success btn-sm" aria-label="Registar pagamento">
                                        <i class="fa fa-money-bill-wave me-1"></i> Pagar
                                    </a>
                                @elseif ($registration->isPending())
                                    <form action="{{ route('registration.confirm', $registration->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm" aria-label="Confirmar matrícula">
                                            <i class="fa fa-check-circle me-1"></i> Confirmar
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('registration.edit', $registration->id) }}" class="btn btn-warning btn-sm text-white" aria-label="Editar">
                                    <i class="fa fa-edit me-1"></i><span class="d-none d-sm-inline"> Editar</span>
                                </a>
                            @endif
                            <a href="{{ route('registration.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="Voltar">
                                <i class="fa fa-arrow-left me-1"></i><span class="d-none d-sm-inline"> Voltar</span>
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- Banner de Confirmação Conciso --}}
                        @if ($registration->isConfirmed())
                            <div class="alert alert-success mb-4 py-2 px-3">
                                <i class="fa fa-check-circle me-2"></i>
                                <strong>Confirmada</strong>
                                @if ($registration->confirmed_at)
                                    em {{ $registration->confirmed_at->format('d/m/Y H:i') }}
                                @endif
                            </div>
                        @elseif (! $registration->hasConfirmedPayment())
                            <div class="alert alert-danger mb-4 py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span>
                                    <i class="fa fa-ban me-2"></i>
                                    <strong>Desactivado</strong> &mdash; Saldo pendente: <strong>{{ number_format($registration->enrollment?->remainingBalance() ?? 0, 2, ',', '.') }} Kz</strong>
                                </span>
                                @if (Auth::user()?->canEdit())
                                    <a href="{{ route('payment.create', ['enrollment_id' => $registration->enrollment_id, 'registration_id' => $registration->id]) }}" class="btn btn-success btn-xs">
                                        Pagar
                                    </a>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-info mb-4 py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span>
                                    <i class="fa fa-check me-2"></i>
                                    <strong>Pagamento liquidado.</strong> Pronta para confirmar.
                                </span>
                                @if (Auth::user()?->canEdit())
                                    <form action="{{ route('registration.confirm', $registration->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-xs">
                                            <i class="fa fa-check-circle me-1"></i> Confirmar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif

                        {{-- Cartões de Resumo --}}
                        <div class="row mb-4">
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-calendar me-1"></i> Ano Lectivo</h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $registration->academic_year }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-calendar-check me-1"></i> Data da Matrícula</h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $registration->registration_date ? $registration->registration_date->format('d/m/Y') : '-' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-book me-1"></i> Curso</h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $registration->enrollment->course->name ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-users me-1"></i> Turma</h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $registration->room->name ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-info-circle me-1"></i> Observações</h6>
                                    <p class="mb-0 cf-pre-line">{{ $registration->notes ?: 'Nenhuma observação registada para esta matrícula.' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            {{-- Dados do Candidato --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 border-bottom pb-2">
                                        <i class="fa fa-user text-muted me-2"></i>Candidato / Inscrição
                                    </h5>
                                    @if ($registration->enrollment)
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Código da Inscrição</small>
                                                <a href="{{ route('enrollment.show', $registration->enrollment->id) }}" class="badge light badge-primary font-w600">
                                                    {{ $registration->enrollment->formattedCode() }}
                                                </a>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Nome Completo</small>
                                                <span class="fs-6 font-w600">{{ $registration->enrollment->name }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">{{ $registration->enrollment->documentTypeLabel() }}</small>
                                                <span class="fs-6">{{ $registration->enrollment->number_of_identify }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Telefone</small>
                                                <span class="fs-6">{{ $registration->enrollment->phone }}</span>
                                            </div>
                                            <div class="col-12">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Email</small>
                                                <span class="fs-6">{{ $registration->enrollment->email }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Inscrição não encontrada.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- Dados da Turma --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 border-bottom pb-2">
                                        <i class="fa fa-users text-muted me-2"></i>Turma Atribuída
                                    </h5>
                                    @if ($registration->room)
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Nome da Turma</small>
                                                <a href="{{ route('room.show', $registration->room->id) }}" class="fs-6 font-w600 text-primary">
                                                    {{ $registration->room->name }}
                                                </a>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Turno</small>
                                                <span class="badge light badge-info">{{ $registration->room->shift }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Horário</small>
                                                <span class="fs-6">
                                                    {{ \Carbon\Carbon::parse($registration->room->start_time)->format('H:i') }} às {{ \Carbon\Carbon::parse($registration->room->end_time)->format('H:i') }}
                                                </span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Sala Física</small>
                                                <span class="fs-6">
                                                    {{ $registration->room->classroom ? 'Sala ' . $registration->room->classroom->number_of_classroom : 'Não definida' }}
                                                </span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Formador</small>
                                                <span class="fs-6">{{ $registration->room->teacher->name ?? 'Não atribuído' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Ocupação</small>
                                                <span class="fs-6">{{ $registration->room->occupiedSeats() }}/{{ $registration->room->max_capacity }} lugares</span>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Turma não encontrada.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- Histórico de Pagamentos e Facturas --}}
                            @php
                                $allPayments = $registration->enrollment?->payments?->sortByDesc('id') ?? collect();
                            @endphp
                            <div class="col-12">
                                <div class="p-4 border rounded bg-white shadow-sm">
                                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2 flex-wrap gap-2">
                                        <h5 class="font-w600 mb-0">
                                            <i class="fa fa-file-invoice-dollar text-muted me-2"></i>Pagamentos e Facturas ({{ $allPayments->count() }})
                                        </h5>
                                        @if (Auth::user()?->canEdit() && ! $registration->hasConfirmedPayment())
                                            <a href="{{ route('payment.create', ['enrollment_id' => $registration->enrollment_id, 'registration_id' => $registration->id]) }}" class="btn btn-success btn-xs">
                                                Novo Pagamento
                                            </a>
                                        @endif
                                    </div>

                                    @if ($allPayments->isNotEmpty())
                                        <div class="table-responsive">
                                            <table class="table table-hover style-1 custom-table cf-mobile-cards mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Factura</th>
                                                        <th>Referência</th>
                                                        <th>Data</th>
                                                        <th>Método</th>
                                                        <th>Montante</th>
                                                        <th>Estado</th>
                                                        <th class="text-end">Acções</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($allPayments as $payment)
                                                        <tr>
                                                            <td data-label="Factura">
                                                                <a href="{{ route('payment.show', $payment->id) }}" class="badge light badge-primary font-w600 text-decoration-none">
                                                                    {{ $payment->invoice_number }}
                                                                </a>
                                                            </td>
                                                            <td data-label="Referência">{{ $payment->reference }}</td>
                                                            <td data-label="Data">{{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}</td>
                                                            <td data-label="Método">{{ $payment->payment_method }}</td>
                                                            <td data-label="Montante"><strong>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</strong></td>
                                                            <td data-label="Estado">
                                                                <span class="badge light {{ $payment->statusBadgeClass() }}">{{ $payment->status }}</span>
                                                            </td>
                                                            <td data-label="Acções" class="text-end">
                                                                <a href="{{ route('payment.invoice', $payment->id) }}" target="_blank" class="btn btn-outline-primary btn-xs">
                                                                    <i class="fa fa-file-invoice-dollar me-1"></i> Factura
                                                                </a>
                                                                @if (Auth::user()?->canEdit() && $payment->isPending())
                                                                    <form action="{{ route('payment.confirm', $payment->id) }}" method="POST" class="d-inline">
                                                                        @csrf
                                                                        <button type="submit" class="btn btn-success btn-xs">
                                                                            <i class="fa fa-check me-1"></i> Confirmar
                                                                        </button>
                                                                    </form>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Nenhum pagamento registado para esta matrícula até ao momento.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
