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
                    {{-- Cabeçalho do Cartão --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h4 class="card-title mb-0">Candidatura: {{ $enrollment->name }}</h4>
                                <span class="badge light badge-primary font-w600">
                                    {{ $enrollment->formattedCode() }}
                                </span>
                            </div>
                            <p class="m-0 subtitle text-muted">Acompanhamento dos dados do candidato, Cursoe matrículas.</p>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('enrollment.edit', $enrollment->id) }}" class="btn btn-warning btn-sm text-white">
                                <i class="fa fa-edit me-1"></i> Editar
                            </a>
                            <a href="{{ route('enrollment.index') }}" class="btn btn-primary btn-sm">
                                <i class="fa fa-arrow-left me-1"></i> Voltar
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- Barra Superior de Resumo do Candidato e Estado Atual --}}
                        <div class="p-3 mb-4 rounded border bg-light">
                            <div class="row align-items-center">
                                <div class="col-md-6 mb-3 mb-md-0 d-flex align-items-center">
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
                                            <i class="fa fa-id-card me-1"></i>{{ $enrollment->number_of_identify }} &bull;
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
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Número do BI</small>
                                            <span class="fs-6 font-w600">{{ $enrollment->number_of_identify }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Email</small>
                                            <span class="fs-6 font-w500">{{ $enrollment->email }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Telefone</small>
                                            <span class="fs-6 font-w500">{{ $enrollment->phone }}</span>
                                        </div>
                                        <div class="col-12">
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
                                        <i class="fa fa-graduation-cap text-muted me-2"></i>Curso Pretendido
                                    </h5>
                                    @if ($enrollment->course)
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Nome do Curso</small>
                                                <span class="fs-6 font-w600">{{ $enrollment->course->name }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Carga Horária</small>
                                                <span class="fs-6 font-w600">{{ $enrollment->course->duration }} horas</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Valor do Curso</small>
                                                <span class="fs-6 font-w600">
                                                    {{ number_format($enrollment->course->value, 2, ',', '.') }} Kz
                                                </span>
                                            </div>
                                            <div class="col-12">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Turno Selecionado</small>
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
                                            <i class="fa fa-id-card-o text-muted me-2"></i>Matrículas Associadas
                                        </h5>
                                        <a href="{{ route('registration.create', ['enrollment_id' => $enrollment->id]) }}" class="btn btn-primary btn-xs">
                                            <i class="fa fa-plus me-1"></i> Nova Matrícula
                                        </a>
                                    </div>
                                    @php
                                        $registrations = $enrollment->relationLoaded('registrations') ? $enrollment->registrations : collect();
                                    @endphp
                                    @if ($registrations->count() > 0)
                                        <div class="table-responsive">
                                            <table class="table table-hover style-1 custom-table mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Código</th>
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
                                                            <td>
                                                                <span class="badge light badge-primary font-w600">
                                                                    {{ $registration->formattedCode() }}
                                                                </span>
                                                            </td>
                                                            <td>{{ $registration->room->name ?? 'N/A' }}</td>
                                                            <td><strong>{{ $registration->academic_year }}</strong></td>
                                                            <td>{{ $registration->registration_date ? $registration->registration_date->format('d/m/Y') : '-' }}</td>
                                                            <td>
                                                                <span class="badge light {{ $registration->statusBadgeClass() }}">
                                                                    {{ $registration->status }}
                                                                </span>
                                                            </td>
                                                            <td class="text-end">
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
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
