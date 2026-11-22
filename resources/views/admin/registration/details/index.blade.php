{{--
    Vista: Detalhes da Matrícula (admin/registration/details/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Detalhes da Matrícula')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    {{-- Cabeçalho do Cartão --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h4 class="card-title mb-0">Matrícula: {{ $registration->formattedCode() }}</h4>
                                <span class="badge light {{ $registration->statusBadgeClass() }}">
                                    {{ $registration->status }}
                                </span>
                            </div>
                            <p class="m-0 subtitle text-muted">Dados do candidato, turma atribuída e ano lectivo.</p>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('registration.edit', $registration->id) }}" class="btn btn-warning btn-sm text-white">
                                <i class="fa fa-edit me-1"></i> Editar
                            </a>
                            <a href="{{ route('registration.index') }}" class="btn btn-primary btn-sm">
                                <i class="fa fa-arrow-left me-1"></i> Voltar
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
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
                                    <h6 class="text-primary mb-1"><i class="fa fa-calendar-check-o me-1"></i> Data da Matrícula</h6>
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
                            {{-- Dados do Candidato / Inscrição --}}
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
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Número do BI</small>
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

                            {{-- Dados da Turma Atribuída --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 border-bottom pb-2">
                                        <i class="fa fa-building text-muted me-2"></i>Turma Atribuída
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
