{{--
    Vista: Painel de Controlo Principal (admin/dashboard/index.blade.php)
    Descrição: Exibe indicadores reais em tempo real de cursos, salas, formadores, turmas,
               inscrições e matrículas, com gráficos interactivos Chart.js e tabelas operacionais.
--}}
@extends('layout.main')

@section('title', 'Painel de Controlo')

@section('content')
<div class="content-body">
    <div class="container-fluid">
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

        {{-- Dados JSON para os gráficos inicializados em public/js/dashboard-init.js --}}
        <div id="dashboardAnalyticsData" class="d-none" data-chart='@json($chartData)'></div>

        {{-- 1. Banner Institucional com Acções Rápidas --}}
        <div class="cf-hero-banner mb-4">
            <div class="row align-items-center g-3">
                <div class="col-xl-7 col-lg-6">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="cf-hero-badge">
                            <i class="fa fa-line-chart me-1"></i> Monitorização em Tempo Real
                        </span>
                        <span class="cf-hero-date">
                            <i class="fa fa-calendar me-1"></i> {{ now()->format('d/m/Y \à\s H:i') }}
                        </span>
                    </div>
                    <h2 class="cf-hero-title mb-1">Centro de Formação &mdash; Gestão Académica</h2>
                    <p class="cf-hero-subtitle mb-0">
                        Visão geral de inscrições, matrículas por ano lectivo, lotação das turmas e recursos pedagógicos.
                    </p>
                </div>
                <div class="col-xl-5 col-lg-6 text-lg-end">
                    <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                        <a href="{{ route('enrollment.create') }}" class="btn cf-btn-hero-light">
                            <i class="fa fa-user-plus me-1"></i> Nova Inscrição
                        </a>
                        <a href="{{ route('registration.create') }}" class="btn cf-btn-hero-outline">
                            <i class="fa fa-id-card-o me-1"></i> Nova Matrícula
                        </a>
                        <a href="{{ route('room.create') }}" class="btn cf-btn-hero-outline">
                            <i class="fa fa-plus me-1"></i> Nova Turma
                        </a>
                    </div>
                </div>
            </div>

            <div class="cf-hero-alerts-strip mt-3 pt-3 d-flex flex-wrap align-items-center gap-2">
                <span class="cf-hero-alert-label me-1">
                    <i class="fa fa-bolt me-1"></i> Resumo rápido:
                </span>
                <a href="{{ route('enrollment.index') }}" class="cf-hero-pill cf-hero-pill-warning">
                    <strong>{{ $pendingEnrollments }}</strong>&nbsp;inscrição(ões) pendente(s)
                </a>
                <a href="{{ route('registration.index') }}" class="cf-hero-pill cf-hero-pill-success">
                    <strong>{{ $activeRegistrations }}</strong>&nbsp;matrícula(s) activa(s)
                </a>
                <a href="{{ route('room.index') }}" class="cf-hero-pill cf-hero-pill-info">
                    <strong>{{ $openRooms }}</strong>&nbsp;turma(s) aberta(s)
                </a>
            </div>
        </div>

        {{-- 2. Cartões KPI Principais --}}
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="cf-kpi-card h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="cf-kpi-label">Matrículas</span>
                            <div class="cf-kpi-value">{{ $totalRegistrations }}</div>
                            <small class="text-muted d-block mt-1">{{ $activeRegistrations }} activa(s) • Ano {{ $currentYear }}: {{ $registrationsCurrentYear }}</small>
                        </div>
                        <div class="cf-kpi-icon cf-kpi-icon-success">
                            <i class="fa fa-id-card"></i>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('registration.index') }}" class="cf-kpi-link">
                            Gerir matrículas <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="cf-kpi-card h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="cf-kpi-label">Inscrições</span>
                            <div class="cf-kpi-value">{{ $totalEnrollments }}</div>
                            <small class="text-muted d-block mt-1">{{ $pendingEnrollments }} pendente(s) de matrícula</small>
                        </div>
                        <div class="cf-kpi-icon cf-kpi-icon-primary">
                            <i class="fa fa-file-text-o"></i>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('enrollment.index') }}" class="cf-kpi-link">
                            Ver candidaturas <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="cf-kpi-card h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="cf-kpi-label">Turmas</span>
                            <div class="cf-kpi-value">{{ $totalRooms }}</div>
                            <small class="text-muted d-block mt-1">{{ $openRooms }} aberta(s) • {{ $ongoingRooms }} em curso</small>
                        </div>
                        <div class="cf-kpi-icon cf-kpi-icon-info">
                            <i class="fa fa-users"></i>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('room.index') }}" class="cf-kpi-link">
                            Consultar turmas <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="cf-kpi-card h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <span class="cf-kpi-label">Cursos</span>
                            <div class="cf-kpi-value">{{ $activeCourses }}</div>
                            <small class="text-muted d-block mt-1">{{ $totalCourses }} registado(s) no catálogo</small>
                        </div>
                        <div class="cf-kpi-icon cf-kpi-icon-warning">
                            <i class="fa fa-book"></i>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <a href="{{ route('course.index') }}" class="cf-kpi-link">
                            Ver cursos <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Mini-Indicadores de Infraestrutura --}}
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <a href="{{ route('teacher.index') }}" class="cf-mini-stat-card">
                    <div class="cf-mini-stat-icon bg-primary-subtle text-primary">
                        <i class="fa fa-user"></i>
                    </div>
                    <div class="cf-mini-stat-body">
                        <span class="cf-mini-stat-title">Formadores</span>
                        <span class="cf-mini-stat-num">{{ $totalTeachers }} docente(s)</span>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-sm-6">
                <a href="{{ route('classroom.index') }}" class="cf-mini-stat-card">
                    <div class="cf-mini-stat-icon bg-info-subtle text-info">
                        <i class="fa fa-building"></i>
                    </div>
                    <div class="cf-mini-stat-body">
                        <span class="cf-mini-stat-title">Salas de Aula</span>
                        <span class="cf-mini-stat-num">{{ $totalClassrooms }} sala(s) • {{ $totalPhysicalSeats }} lugares</span>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-sm-6">
                <a href="{{ route('room.index') }}" class="cf-mini-stat-card">
                    <div class="cf-mini-stat-icon bg-success-subtle text-success">
                        <i class="fa fa-pie-chart"></i>
                    </div>
                    <div class="cf-mini-stat-body">
                        <span class="cf-mini-stat-title">Vagas nas Turmas</span>
                        <span class="cf-mini-stat-num">{{ $totalOccupiedSeats }} de {{ $totalRoomCapacity }} ocupadas ({{ $occupancyRate }}%)</span>
                    </div>
                </a>
            </div>

            <div class="col-xl-3 col-sm-6">
                <a href="{{ route('registration.index') }}" class="cf-mini-stat-card">
                    <div class="cf-mini-stat-icon bg-warning-subtle text-warning">
                        <i class="fa fa-calendar"></i>
                    </div>
                    <div class="cf-mini-stat-body">
                        <span class="cf-mini-stat-title">Ano Lectivo {{ $currentYear }}</span>
                        <span class="cf-mini-stat-num">{{ $registrationsCurrentYear }} matrícula(s)</span>
                    </div>
                </a>
            </div>
        </div>

        {{-- 4. Gráficos Analíticos (Chart.js via dashboard-init.js) --}}
        <div class="row g-3 mb-4">
            <div class="col-xl-8">
                <div class="card cf-dashboard-card h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="cf-card-header-info">
                            <h5 class="card-title mb-0">Evolução de Inscrições e Matrículas</h5>
                            <small class="text-muted">Comparativo mensal dos últimos 6 meses</small>
                        </div>
                        <div class="cf-chart-summary-group">
                            <div class="cf-chart-summary-pill">
                                <small class="text-muted d-block">6 Meses (Inscrições)</small>
                                <strong class="text-primary">{{ array_sum($chartData['monthlyEnrollments']) }}</strong>
                            </div>
                            <div class="cf-chart-summary-pill">
                                <small class="text-muted d-block">6 Meses (Matrículas)</small>
                                <strong class="text-success">{{ array_sum($chartData['monthlyStudents']) }}</strong>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="cf-chart-container">
                            <canvas id="enrollmentRevenueChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card cf-dashboard-card h-100 mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Turmas por Turno</h5>
                        <small class="text-muted">Distribuição de todas as turmas registadas</small>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div class="cf-doughnut-container my-2">
                            <canvas id="shiftDistributionChart"></canvas>
                        </div>
                        <div class="row g-2 mt-3 pt-3 border-top text-center">
                            <div class="col-4">
                                <small class="text-muted d-block">Manhã</small>
                                <strong>{{ $chartData['shiftSeries'][0] ?? 0 }}</strong>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Tarde</small>
                                <strong>{{ $chartData['shiftSeries'][1] ?? 0 }}</strong>
                            </div>
                            <div class="col-4">
                                <small class="text-muted d-block">Pós-Lab.</small>
                                <strong>{{ $chartData['shiftSeries'][2] ?? 0 }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Tabelas Operacionais Recentes --}}
        <div class="row g-3">
            {{-- Últimas Matrículas --}}
            <div class="col-xl-6">
                <div class="card cf-dashboard-card mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="card-title mb-0">Últimas Matrículas</h5>
                            <small class="text-muted">Registos mais recentes por ano lectivo</small>
                        </div>
                        <a href="{{ route('registration.index') }}" class="btn btn-outline-primary btn-xs">
                            Ver Todas
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="cf-dashboard-table-wrap">
                            <table class="table table-hover cf-dashboard-table custom-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Candidato</th>
                                        <th>Turma</th>
                                        <th>Ano</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentRegistrations as $registration)
                                        <tr>
                                            <td data-label="Código">
                                                <a href="{{ route('registration.show', $registration->id) }}" class="badge light badge-primary font-w600 text-decoration-none">
                                                    {{ $registration->formattedCode() }}
                                                </a>
                                            </td>
                                            <td data-label="Candidato">
                                                <div class="cf-table-cell-text text-truncate">
                                                    <strong>{{ $registration->enrollment->name ?? 'N/A' }}</strong>
                                                </div>
                                                <small class="text-muted">{{ $registration->enrollment->course->name ?? 'N/A' }}</small>
                                            </td>
                                            <td data-label="Turma">{{ $registration->room->name ?? 'N/A' }}</td>
                                            <td data-label="Ano"><strong>{{ $registration->academic_year }}</strong></td>
                                            <td data-label="Estado">
                                                <span class="badge light {{ $registration->statusBadgeClass() }}">
                                                    {{ $registration->status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">
                                                <i class="fa fa-info-circle me-1"></i> Nenhuma matrícula registada até ao momento.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Turmas Activas & Lotação --}}
            <div class="col-xl-6">
                <div class="card cf-dashboard-card mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="card-title mb-0">Turmas Abertas e em Curso</h5>
                            <small class="text-muted">Controlo rápido de vagas e lotação</small>
                        </div>
                        <a href="{{ route('room.index') }}" class="btn btn-outline-primary btn-xs">
                            Ver Todas
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="cf-dashboard-table-wrap">
                            <table class="table table-hover cf-dashboard-table custom-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Turma</th>
                                        <th>Turno</th>
                                        <th>Vagas</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($activeRooms as $room)
                                        @php
                                            $occupied = $room->occupiedSeats();
                                            $capacity = $room->max_capacity;
                                            $pct = $room->occupancyPercentage();
                                        @endphp
                                        <tr>
                                            <td data-label="Turma">
                                                <a href="{{ route('room.show', $room->id) }}" class="font-w600 text-dark d-block text-decoration-none">
                                                    {{ $room->name }}
                                                </a>
                                                <small class="text-muted">{{ $room->course->name ?? 'N/A' }}</small>
                                            </td>
                                            <td data-label="Turno">
                                                <span class="badge light badge-info">{{ $room->shift }}</span>
                                            </td>
                                            <td data-label="Vagas" style="min-width: 120px;">
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <strong>{{ $occupied }}/{{ $capacity }}</strong>
                                                    <span class="text-muted">{{ $pct }}%</span>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </td>
                                            <td data-label="Estado">
                                                <span class="badge light {{ $room->status === 'Aberta' ? 'badge-success' : 'badge-warning' }}">
                                                    {{ $room->status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                <i class="fa fa-info-circle me-1"></i> Nenhuma turma aberta ou em curso no momento.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
