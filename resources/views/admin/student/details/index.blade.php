{{--
    Vista: Ficha do Formando (admin/student/details/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Ficha do Formando')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    {{-- Cabeçalho da Ficha do Formando --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h4 class="card-title mb-0">{{ $student->enrollment->name ?? 'Formando' }}</h4>
                            @if ($student->student_number)
                                <span class="badge light badge-primary font-w700">
                                    Nº Estudante: {{ $student->student_number }}
                                </span>
                            @endif
                            <span class="badge light {{ $student->statusBadgeClass() }}">
                                {{ $student->status }}
                            </span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($student->isGraduate())
                                <a href="{{ route('graduate.certificate', $student->id) }}" target="_blank" rel="noopener noreferrer" data-no-pjax="true" class="btn btn-primary btn-sm">
                                    <i class="fa fa-print me-1"></i> Imprimir Certificado
                                </a>
                            @endif
                            <a href="{{ route('registration.show', $student->id) }}" class="btn btn-outline-primary btn-sm">
                                <i class="fa fa-id-card me-1"></i> Matrícula
                            </a>
                            <a href="{{ route('student.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-arrow-left me-1"></i> Voltar
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- Cartões de Resumo --}}
                        <div class="row mb-4">
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-book-open me-1"></i> Curso</h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $student->enrollment->course->name ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-users me-1"></i> Turma</h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $student->room->name ?? 'N/A' }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-calendar me-1"></i> Ano Lectivo</h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $student->academic_year }}</p>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1"><i class="fa fa-check-circle me-1"></i> Confirmado em</h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $student->confirmed_at ? $student->confirmed_at->format('d/m/Y') : '-' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            {{-- Dados Pessoais --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 border-bottom pb-2">
                                        <i class="fa fa-user text-muted me-2"></i>Dados Pessoais
                                    </h5>
                                    @if ($student->enrollment)
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Nome Completo</small>
                                                <span class="fs-6 font-w600">{{ $student->enrollment->name }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">{{ $student->enrollment->documentTypeLabel() }}</small>
                                                <span class="fs-6">{{ $student->enrollment->number_of_identify }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Género</small>
                                                <span class="fs-6">{{ $student->enrollment->gender ?: '-' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Contacto</small>
                                                <span class="fs-6">{{ $student->enrollment->phone }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Email</small>
                                                <span class="fs-6">{{ $student->enrollment->email }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Inscrição</small>
                                                <a href="{{ route('enrollment.show', $student->enrollment->id) }}" class="badge light badge-primary font-w600">
                                                    {{ $student->enrollment->formattedCode() }}
                                                </a>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Dados pessoais não encontrados.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- Dados Académicos / Turma --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 border-bottom pb-2">
                                        <i class="fa fa-users text-muted me-2"></i>Dados da Turma
                                    </h5>
                                    @if ($student->room)
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Turma</small>
                                                <a href="{{ route('room.show', $student->room->id) }}" class="fs-6 font-w600 text-primary">
                                                    {{ $student->room->name }}
                                                </a>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Turno</small>
                                                <span class="badge light badge-info">{{ $student->room->shift }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Horário</small>
                                                <span class="fs-6">
                                                    {{ \Carbon\Carbon::parse($student->room->start_time)->format('H:i') }} às {{ \Carbon\Carbon::parse($student->room->end_time)->format('H:i') }}
                                                </span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Sala Física</small>
                                                <span class="fs-6">
                                                    {{ $student->room->classroom ? 'Sala ' . $student->room->classroom->number_of_classroom : 'Não definida' }}
                                                </span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Formador</small>
                                                <span class="fs-6">{{ $student->room->teacher->name ?? 'Não atribuído' }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Ocupação</small>
                                                <span class="fs-6">{{ $student->room->occupiedSeats() }}/{{ $student->room->max_capacity }} lugares</span>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Turma não encontrada.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- Histórico de Pagamentos --}}
                            @php
                                $allPayments = $student->enrollment?->payments?->sortByDesc('id') ?? collect();
                            @endphp
                            <div class="col-12">
                                <div class="p-4 border rounded bg-white shadow-sm">
                                    <h5 class="font-w600 mb-3 border-bottom pb-2">
                                        <i class="fa fa-file-invoice-dollar text-muted me-2"></i>Pagamentos e Facturas ({{ $allPayments->count() }})
                                    </h5>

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
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Nenhum pagamento registado até ao momento.</p>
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
