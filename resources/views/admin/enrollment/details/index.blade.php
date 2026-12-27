{{--
    Vista: Detalhes da Candidatura / Inscrição (admin/enrollment/details/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Detalhes da Candidatura')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h4 class="card-title mb-0">{{ $enrollment->name }}</h4>
                            <span class="badge light badge-primary font-w600">
                                {{ $enrollment->formattedCode() }}
                            </span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if (Auth::user()?->canEdit())
                                <a href="{{ route('payment.create', ['enrollment_id' => $enrollment->id]) }}" class="btn btn-success btn-sm" aria-label="Registar pagamento">
                                    <i class="fa fa-money-bill-wave me-1"></i> Registar Pagamento
                                </a>
                                <a href="{{ route('enrollment.edit', $enrollment->id) }}" class="btn btn-warning btn-sm text-white" aria-label="Editar">
                                    <i class="fa fa-edit me-1"></i><span class="d-none d-sm-inline"> Editar</span>
                                </a>
                            @endif
                            <a href="{{ route('enrollment.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="Voltar">
                                <i class="fa fa-arrow-left me-1"></i><span class="d-none d-sm-inline"> Voltar</span>
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- Barra Superior de Resumo do Candidato e Estado Actual --}}
                        <div class="p-3 mb-4 rounded border bg-light">
                            <div class="row align-items-center">
                                <div class="col-md-6 mb-3 mb-md-0 d-flex align-items-center">
                                    {{-- Fotografia do candidato guardada em `storage/app/public/enrollments/` e servida via `public/storage`; sem foto, apresenta um ícone genérico --}}
                                    @if ($enrollment->image)
                                        <img src="{{ asset('storage/' . $enrollment->image) }}"
                                             class="candidate-avatar-sm me-3"
                                             alt="{{ $enrollment->name }}">
                                    @else
                                        <div class="candidate-avatar-placeholder-sm me-3">
                                            <i class="fa fa-user fa-lg"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <h5 class="mb-0 font-w600">{{ $enrollment->name }}</h5>
                                        <small class="text-muted">
                                            <i class="fa fa-id-card me-1"></i>{{ $enrollment->formattedDocument() }} &bull;
                                            <i class="fa fa-phone ms-2 me-1"></i>{{ $enrollment->phone }}
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-6 text-md-end">
                                    <span class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Estado da Candidatura</span>
                                    <span class="badge light {{ $enrollment->statusBadgeClass() }} fs-6 px-3 py-2">
                                        {{ $enrollment->status }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Grelha de Informações Detalhadas --}}
                        <div class="row g-4">
                            {{-- 1. Dados Pessoais do Candidato --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 border-bottom pb-2">
                                        <i class="fa fa-user text-muted me-2"></i>Dados Pessoais do Candidato
                                    </h5>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Nome Completo</small>
                                            <span class="fs-6 font-w600">{{ $enrollment->name }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">{{ $enrollment->documentTypeLabel() }}</small>
                                            <span class="fs-6 font-w600">{{ $enrollment->number_of_identify }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Email</small>
                                            <span class="fs-6 font-w500">{{ $enrollment->email }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Contacto</small>
                                            <span class="fs-6 font-w500">{{ $enrollment->phone }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Género</small>
                                            <span class="fs-6 font-w500">{{ $enrollment->gender ?: 'Não especificado' }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Data de Registo</small>
                                            <span class="fs-6">
                                                {{ $enrollment->date ? $enrollment->date->format('d/m/Y \à\s H:i') : ($enrollment->created_at ? $enrollment->created_at->format('d/m/Y \à\s H:i') : '-') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- 2. Curso--}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 border-bottom pb-2">
                                        <i class="fa fa-book-open text-muted me-2"></i>Curso Pretendido
                                    </h5>
                                    @if ($enrollment->course)
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Nome do Curso</small>
                                                <span class="fs-6 font-w600">{{ $enrollment->course->name }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Carga Horária</small>
                                                <span class="fs-6 font-w600">{{ $enrollment->course->formattedDuration() }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Valor Contratado (Líquido)</small>
                                                <span class="fs-6 font-w600">
                                                    {{ number_format($enrollment->netCourseFee(), 2, ',', '.') }} Kz
                                                </span>
                                                @if ($enrollment->effectiveDiscountAmount() > 0)
                                                    <small class="d-block text-info">
                                                        Base: {{ number_format($enrollment->effectiveCourseFee(), 2, ',', '.') }} Kz (Desc.: -{{ number_format($enrollment->effectiveDiscountAmount(), 2, ',', '.') }} Kz)
                                                    </small>
                                                @endif
                                            </div>
                                            <div class="col-12">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Turno Seleccionado</small>
                                                <span class="badge light badge-primary">{{ $enrollment->shift }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Nenhum curso associado.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- 3. Matrículas Associadas --}}
                            <div class="col-12">
                                <div class="p-4 border rounded bg-white shadow-sm">
                                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2 flex-wrap gap-2">
                                        <h5 class="font-w600 mb-0">
                                            <i class="fa fa-id-card text-muted me-2"></i>Matrículas Associadas
                                        </h5>
                                        @if (Auth::user()?->canEdit())
                                            <a href="{{ route('registration.create', ['enrollment_id' => $enrollment->id]) }}" class="btn btn-primary btn-xs">
                                                Nova Matrícula
                                            </a>
                                        @endif
                                    </div>
                                    @php
                                        $registrations = $enrollment->relationLoaded('registrations') ? $enrollment->registrations : collect();
                                    @endphp
                                    @if ($registrations->count() > 0)
                                        <div class="table-responsive">
                                            <table class="table table-hover style-1 custom-table cf-mobile-cards mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Nº Estudante / Matrícula</th>
                                                        <th>Turma</th>
                                                        <th>Ano Lectivo</th>
                                                        <th>Data</th>
                                                        <th>Estado</th>
                                                        <th class="text-end">Acções</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($registrations as $registration)
                                                        <tr>
                                                            <td data-label="Nº Estudante">
                                                                <div class="cf-cell-content">
                                                                    @if ($registration->student_number)
                                                                        <span class="badge light badge-success font-w600 d-inline-block mb-1">
                                                                            {{ $registration->student_number }}
                                                                        </span>
                                                                    @else
                                                                        <span class="badge light badge-secondary d-inline-block mb-1">
                                                                            Por atribuir
                                                                        </span>
                                                                    @endif
                                                                    <small class="d-block text-muted">{{ $registration->formattedCode() }}</small>
                                                                </div>
                                                            </td>
                                                            <td data-label="Turma">{{ $registration->room->name ?? 'N/A' }}</td>
                                                            <td data-label="Ano Lectivo"><strong>{{ $registration->academic_year }}</strong></td>
                                                            <td data-label="Data">{{ $registration->registration_date ? $registration->registration_date->format('d/m/Y') : '-' }}</td>
                                                            <td data-label="Estado">
                                                                <span class="badge light {{ $registration->statusBadgeClass() }}">
                                                                    {{ $registration->status }}
                                                                </span>
                                                            </td>
                                                            <td data-label="Acções" class="text-end">
                                                                <a href="{{ route('registration.show', $registration->id) }}" class="btn btn-outline-primary btn-xs">
                                                                    <i class="fa fa-eye me-1"></i> Ver
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Nenhuma matrícula registada para esta inscrição até ao momento.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- 4. Pagamentos e Facturas Associados --}}
                            @php
                                $payments = $enrollment->relationLoaded('payments') ? $enrollment->payments->sortByDesc('id') : collect();
                            @endphp
                            <div class="col-12">
                                <div class="p-4 border rounded bg-white shadow-sm">
                                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2 flex-wrap gap-2">
                                        <div>
                                            <h5 class="font-w600 mb-0">
                                                <i class="fa fa-money-bill-wave text-muted me-2"></i>Conta Corrente, Facturas e Recibos
                                            </h5>
                                            <small class="text-muted">
                                                Propina Paga: <strong class="text-success">{{ number_format($enrollment->confirmedTuitionPaymentsTotal(), 2, ',', '.') }} Kz</strong>
                                                @if ($enrollment->confirmedExtraPaymentsTotal() > 0)
                                                    &bull; Taxas Extras: <strong>{{ number_format($enrollment->confirmedExtraPaymentsTotal(), 2, ',', '.') }} Kz</strong>
                                                @endif
                                                &bull; Saldo em Dívida: <strong class="{{ $enrollment->remainingBalance() > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($enrollment->remainingBalance(), 2, ',', '.') }} Kz</strong>
                                                @if ($enrollment->creditBalance() > 0)
                                                    &bull; Saldo a Favor (Crédito): <strong class="text-success">{{ number_format($enrollment->creditBalance(), 2, ',', '.') }} Kz</strong>
                                                @endif
                                            </small>
                                        </div>
                                        @if (Auth::user()?->canEdit())
                                            <a href="{{ route('payment.create', ['enrollment_id' => $enrollment->id]) }}" class="btn btn-success btn-xs">
                                                Registar Pagamento
                                            </a>
                                        @endif
                                    </div>
                                    @if ($payments->count() > 0)
                                        <div class="table-responsive">
                                            <table class="table table-hover style-1 custom-table cf-mobile-cards mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Factura / Recibo</th>
                                                        <th>Categoria</th>
                                                        <th>Data</th>
                                                        <th>Método</th>
                                                        <th>Montante</th>
                                                        <th>Estado</th>
                                                        <th class="text-end">Acções</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($payments as $payment)
                                                        <tr>
                                                            <td data-label="Factura / Recibo">
                                                                <a href="{{ route('payment.show', $payment->id) }}" class="badge light badge-primary font-w600 text-decoration-none">
                                                                    {{ $payment->invoice_number }}
                                                                </a>
                                                                @if ($payment->hasReceipt())
                                                                    <small class="d-block text-success font-w600">{{ $payment->receipt_number }}</small>
                                                                @endif
                                                            </td>
                                                            <td data-label="Categoria">{{ $payment->payment_type ?: 'Propina do Curso' }}</td>
                                                            <td data-label="Data">{{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}</td>
                                                            <td data-label="Método">{{ $payment->payment_method }}</td>
                                                            <td data-label="Montante"><strong>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</strong></td>
                                                            <td data-label="Estado">
                                                                <span class="badge light {{ $payment->statusBadgeClass() }}">{{ $payment->status }}</span>
                                                            </td>
                                                            <td data-label="Acções" class="text-end">
                                                                <a href="{{ route('payment.invoice', $payment->id) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-primary btn-xs">
                                                                    <i class="fa fa-file-invoice-dollar me-1"></i> Factura
                                                                </a>
                                                                @if ($payment->isConfirmed() || $payment->hasReceipt())
                                                                    <a href="{{ route('payment.receipt', $payment->id) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-success btn-xs">
                                                                        <i class="fa fa-receipt me-1"></i> Recibo
                                                                    </a>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Nenhum pagamento registado para esta inscrição até ao momento.</p>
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
