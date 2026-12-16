{{--
    Vista: Painel de Controlo Principal (admin/dashboard/index.blade.php)
    Design System: Academia Institucional (Azul Institucional #1D4ED8 / #0F172A)
    Foco prioritário na Gestão Académica, com indicadores financeiros em bloco de apoio.
--}}
@extends('layout.main')

@section('title', 'Dashboard')

@section('content')
{{-- Cálculo da saudação conforme a hora do dia e variáveis auxiliares dos KPIs --}}
@php
    $hour = (int) now()->format('H');
    $greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');
    $featuredRevenue = $currentMonthRevenue > 0 ? $currentMonthRevenue : $confirmedRevenue;
    $activeRoomsTotal = $openRooms + $ongoingRooms;
@endphp
<div class="content-body">
    <div class="container-fluid">
        {{-- Alertas de feedback de sessão (sucesso ou erro) --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4 cf-animate-in">
                <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4 cf-animate-in">
                <i class="fa fa-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        {{-- Dados JSON para os gráficos inicializados em public/js/dashboard-init.js --}}
        <div id="dashboardAnalyticsData" class="d-none" data-chart='@json($chartData)'></div>

        {{-- 1. Cabeçalho de Boas-Vindas (foco na Gestão Académica) --}}
        <div class="cf-greeting-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 cf-animate-in">
            <div>
            </div>
            @if (Auth::user()?->canEdit())
                <div class="cf-greeting-actions d-flex flex-wrap gap-2">
                    <a href="{{ route('enrollment.create') }}" class="btn btn-primary btn-sm cf-pill-btn" aria-label="Registar inscrição">
                        <span>Registar Inscrição</span>
                    </a>
                    <a href="{{ route('registration.create') }}" class="btn btn-outline-primary btn-sm cf-pill-btn" aria-label="Registar matrícula">
                        <i class="fa fa-id-card me-1"></i><span>Registar Matrícula</span>
                    </a>
                </div>
            @endif
        </div>

        {{-- 2. Linha 1: 4 Cartões KPI Académicos Principais --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <a href="{{ route('course.index') }}" class="cf-kpi-card cf-kpi-academia cf-stagger-1 h-100">
                    <div class="cf-kpi-top">
                        <div class="cf-kpi-badge-box cf-kpi-box-purple">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                            </svg>
                        </div>
                        <div class="cf-kpi-meta">
                            <span class="cf-kpi-label">Cursos</span>
                            <div class="cf-kpi-value" data-count-up="{{ $totalCourses }}">{{ $totalCourses }}</div>
                        </div>
                    </div>
                    <div class="cf-kpi-trend cf-trend-up">
                        <span>&uarr; {{ $activeCourses }} activo(s)</span>
                    </div>
                </a>
            </div>

            <div class="col-6 col-xl-3">
                <a href="{{ route('enrollment.index') }}" class="cf-kpi-card cf-kpi-academia cf-stagger-2 h-100">
                    <div class="cf-kpi-top">
                        <div class="cf-kpi-badge-box cf-kpi-box-sky">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                            </svg>
                        </div>
                        <div class="cf-kpi-meta">
                            <span class="cf-kpi-label">Formandos</span>
                            <div class="cf-kpi-value" data-count-up="{{ $totalEnrollments }}">{{ $totalEnrollments }}</div>
                        </div>
                    </div>
                    <div class="cf-kpi-trend cf-trend-up">
                        <span>H: {{ number_format($genderStats['male_percentage'], 0) }}% &bull; M: {{ number_format($genderStats['female_percentage'], 0) }}%</span>
                    </div>
                </a>
            </div>

            <div class="col-6 col-xl-3">
                <a href="{{ route('registration.index') }}" class="cf-kpi-card cf-kpi-academia cf-stagger-3 h-100">
                    <div class="cf-kpi-top">
                        <div class="cf-kpi-badge-box cf-kpi-box-emerald">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                <circle cx="8" cy="10" r="2"></circle>
                                <path d="M5.5 16c.6-1.5 1.5-2 2.5-2s1.9.5 2.5 2"></path>
                                <line x1="14" y1="10" x2="19" y2="10"></line>
                                <line x1="14" y1="14" x2="18" y2="14"></line>
                            </svg>
                        </div>
                        <div class="cf-kpi-meta">
                            <span class="cf-kpi-label">Matrículas</span>
                            <div class="cf-kpi-value" data-count-up="{{ $totalRegistrations }}">{{ $totalRegistrations }}</div>
                        </div>
                    </div>
                    <div class="cf-kpi-trend cf-trend-up">
                        <span>&uarr; {{ $activeRegistrations }} confirmada(s) ({{ number_format($conversionRate, 0) }}%)</span>
                    </div>
                </a>
            </div>

            <div class="col-6 col-xl-3">
                <a href="{{ route('room.index') }}" class="cf-kpi-card cf-kpi-academia cf-stagger-4 h-100">
                    <div class="cf-kpi-top">
                        <div class="cf-kpi-badge-box cf-kpi-box-amber">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                        <div class="cf-kpi-meta">
                            <span class="cf-kpi-label">Turmas</span>
                            <div class="cf-kpi-value" data-count-up="{{ $totalRooms }}">{{ $totalRooms }}</div>
                        </div>
                    </div>
                    <div class="cf-kpi-trend cf-trend-up">
                        <span>{{ $activeRoomsTotal }} activa(s) &bull; {{ $totalTeachers }} formador(es)</span>
                    </div>
                </a>
            </div>
        </div>

        {{-- 3. Linha 2: Balanço dos Últimos 6 Meses + Actividade Recente + Agenda de Turmas --}}
        <div class="row g-3 mb-4">
            {{-- Gráfico Principal: Balanço dos Últimos 6 Meses (Académico: Inscrições/Matrículas | Financeiro: Receita) --}}
            <div class="col-xl-5 col-lg-12">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="cf-section-icon-mini">
                                <i class="fa fa-chart-column" id="mainDashboardChartIcon"></i>
                            </span>
                            <div>
                                <h5 class="card-title mb-0" id="mainDashboardChartTitle">Balanço dos Últimos 6 Meses</h5>
                                <small class="text-muted d-block" id="mainDashboardChartSubtitle">Inscrições e matrículas registadas por mês</small>
                            </div>
                        </div>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Alternar vista do balanço">
                            <button type="button" class="btn btn-primary btn-xs" data-chart-mode="academic">Académico</button>
                            <button type="button" class="btn btn-outline-primary btn-xs" data-chart-mode="finance">Financeiro</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="cf-chart-container cf-chart-skeleton" data-chart-wrap>
                            <canvas id="enrollmentRevenueChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Lista Compacta: Actividade Recente --}}
            <div class="col-xl-4 col-lg-7">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="cf-section-icon-mini">
                                <i class="fa fa-clock-rotate-left"></i>
                            </span>
                            <h5 class="card-title mb-0">Actividade Recente</h5>
                        </div>
                        <a href="{{ route('registration.index') }}" class="cf-link-inline" aria-label="Ver todas as matrículas">
                            <span class="d-none d-sm-inline">Ver todas</span> <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        @forelse ($recentEnrollmentsFeed as $index => $activity)
                            @php
                                $avatarTone = match ($index % 3) {
                                    0 => 'cf-avatar-tone-purple',
                                    1 => 'cf-avatar-tone-sky',
                                    default => 'cf-avatar-tone-amber',
                                };
                            @endphp
                            <a href="{{ $activity['url'] }}" class="cf-activity-row">
                                <div class="cf-initials-avatar {{ $avatarTone }}">
                                    {{ $activity['initials'] }}
                                </div>
                                <div class="cf-activity-info">
                                    <strong class="cf-activity-name text-truncate d-block">{{ $activity['name'] }}</strong>
                                    <small class="cf-activity-sub text-truncate d-block">{{ $activity['course'] }}</small>
                                </div>
                                <div class="cf-activity-meta text-end">
                                    <small class="cf-activity-time d-block">
                                        {{ $activity['timestamp'] ? $activity['timestamp']->format('d/m, H:i') : 'Recente' }}
                                    </small>
                                    <span class="cf-soft-pill {{ $activity['status_variant'] === 'success' ? 'cf-soft-pill-success' : 'cf-soft-pill-info' }}">
                                        {{ $activity['status_label'] }}
                                    </span>
                                </div>
                            </a>
                        @empty
                            <div class="cf-empty-mini text-center py-4 text-muted">
                                <i class="fa fa-info-circle me-1"></i> Sem inscrições ou matrículas recentes.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Lista Timeline: Actividades / Turmas em Curso --}}
            <div class="col-xl-3 col-lg-5">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="cf-section-icon-mini">
                                <i class="fa fa-calendar"></i>
                            </span>
                            <h5 class="card-title mb-0">Turmas</h5>
                        </div>
                        <a href="{{ route('room.index') }}" class="cf-link-inline">
                            Ver todas <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        @forelse ($activeRooms->take(4) as $room)
                            <a href="{{ route('room.show', $room->id) }}" class="cf-schedule-item">
                                <span class="cf-schedule-dot" aria-hidden="true"></span>
                                <div class="cf-schedule-body">
                                    <strong class="cf-schedule-time d-block">
                                        {{ $room->start_time ? \Carbon\Carbon::parse($room->start_time)->format('H:i') : '--:--' }}
                                        &ndash;
                                        {{ $room->end_time ? \Carbon\Carbon::parse($room->end_time)->format('H:i') : '--:--' }}
                                    </strong>
                                    <span class="cf-schedule-title d-block text-truncate">
                                        Aula &ndash; {{ $room->course->name ?? $room->name }}
                                    </span>
                                    <small class="text-muted">{{ $room->name }} &bull; {{ $room->shift }}</small>
                                </div>
                            </a>
                        @empty
                            <div class="cf-empty-mini text-center py-4 text-muted">
                                <i class="fa fa-calendar-days me-1"></i> Nenhuma turma aberta ou em curso.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Linha 3: Distribuição por Curso + Taxa de Ocupação das Salas + Distribuição por Género --}}
        <div class="row g-3 mb-4">
            {{-- Distribuição por Curso --}}
            <div class="col-xl-4 col-md-6">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Distribuição por Curso</h5>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-between gap-3 flex-wrap flex-sm-nowrap">
                        <div class="cf-course-doughnut-box cf-chart-skeleton" data-chart-wrap>
                            <canvas id="courseDistributionChart"></canvas>
                        </div>
                        <ul class="cf-legend-list list-unstyled mb-0 flex-grow-1">
                            @forelse ($courseDistribution as $index => $item)
                                <li class="cf-legend-item">
                                    <span class="cf-legend-name">
                                        <span class="cf-legend-dot cf-dot-color-{{ $index % 4 }}"></span>
                                        <span class="text-truncate">{{ $item['name'] }}</span>
                                    </span>
                                    <strong class="cf-legend-pct">{{ $item['percentage'] }}%</strong>
                                </li>
                            @empty
                                <li class="text-muted small">Sem dados de cursos cadastrados.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Taxa de Ocupação das Salas --}}
            <div class="col-xl-4 col-md-6">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Taxa de Ocupação das Salas</h5>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-between gap-3">
                        <div class="cf-occupancy-ring" data-occupancy-pct="{{ $occupancyRate }}" role="img" aria-label="Taxa de ocupação {{ $occupancyRate }}%">
                            <svg viewBox="0 0 120 120" class="cf-ring-svg">
                                <circle class="cf-ring-track" cx="60" cy="60" r="48"></circle>
                                <circle class="cf-ring-progress" cx="60" cy="60" r="48"></circle>
                            </svg>
                            <span class="cf-ring-value">{{ $occupancyRate }}%</span>
                        </div>
                        <div class="cf-occupancy-stats flex-grow-1">
                            <span class="cf-occupancy-label d-block">Salas Ocupadas</span>
                            <div class="cf-occupancy-fraction">
                                {{ $occupiedClassroomsCount }} / {{ $totalClassrooms }}
                            </div>
                            <span class="cf-occupancy-sub d-block mt-1">
                                {{ $totalOccupiedSeats }} de {{ $totalRoomCapacity }} vagas preenchidas
                            </span>
                            <a href="{{ route('classroom.index') }}" class="cf-link-inline mt-2 d-inline-block">
                                Gerir salas <i class="fa fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Distribuição por Género (Homens vs. Mulheres) --}}
            <div class="col-xl-4 col-md-12">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Distribuição por Género</h5>
                        <a href="{{ route('report.courseAdoption') }}" class="cf-link-inline">
                            Relatório <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <ul class="cf-legend-list list-unstyled mb-3">
                            <li class="cf-legend-item">
                                <span class="cf-legend-name">
                                    <span class="cf-legend-dot cf-dot-purple"></span>
                                    <span><i class="fa fa-mars me-1" aria-hidden="true"></i>Homens ({{ $genderStats['male_count'] }})</span>
                                </span>
                                <strong class="cf-legend-pct">{{ number_format($genderStats['male_percentage'], 1, ',', '.') }}%</strong>
                            </li>
                            <li class="cf-legend-item">
                                <span class="cf-legend-name">
                                    <span class="cf-legend-dot cf-dot-color-1"></span>
                                    <span><i class="fa fa-venus me-1" aria-hidden="true"></i>Mulheres ({{ $genderStats['female_count'] }})</span>
                                </span>
                                <strong class="cf-legend-pct">{{ number_format($genderStats['female_percentage'], 1, ',', '.') }}%</strong>
                            </li>
                            @if ($genderStats['unspecified_count'] > 0)
                                <li class="cf-legend-item">
                                    <span class="cf-legend-name">
                                        <span class="cf-legend-dot cf-dot-amber"></span>
                                        <span>Não especificado</span>
                                    </span>
                                    <strong class="cf-legend-pct">{{ $genderStats['unspecified_count'] }}</strong>
                                </li>
                            @endif
                        </ul>

                        <div class="cf-segmented-bar" aria-label="Proporção de homens e mulheres">
                            <div class="cf-seg-fill bg-primary progress-bar" role="progressbar" data-progress="{{ $genderStats['male_percentage'] }}"></div>
                            <div class="cf-seg-fill bg-info progress-bar" role="progressbar" data-progress="{{ $genderStats['female_percentage'] }}"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Acesso Rápido Operacional: Turmas Activas (destaque) + Apoio Financeiro --}}
        <div class="row g-3">
            {{-- Tabela rápida das turmas abertas ou em curso com progresso de vagas --}}
            <div class="col-xl-6">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="card-title mb-0">Turmas Activas</h5>
                        <a href="{{ route('room.index') }}" class="cf-link-inline" aria-label="Ver todas as turmas">
                            <span class="d-none d-sm-inline">Ver todas</span> <i class="fa fa-arrow-right ms-1"></i>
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
                                        <th class="text-end">Lista</th>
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
                                            <td data-label="Vagas" class="cf-col-min-w-140">
                                                <div class="cf-progress-cell">
                                                    <div class="d-flex justify-content-between small mb-1">
                                                        <strong>{{ $occupied }}/{{ $capacity }}</strong>
                                                        <span class="text-muted">{{ $pct }}%</span>
                                                    </div>
                                                    <div class="progress cf-progress-thin">
                                                        <div class="progress-bar bg-primary" role="progressbar" data-progress="{{ $pct }}" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Lista" class="text-end">
                                                <a href="{{ route('room.printStudents', $room->id) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-primary btn-xs">
                                                    <i class="fa fa-print me-1"></i> Lista Nominal
                                                </a>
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

            {{-- Tabela rápida do resumo financeiro e últimos pagamentos registados --}}
            <div class="col-xl-6">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="card-title mb-0">Resumo Financeiro &amp; Pagamentos</h5>
                            <small class="text-muted">
                                Confirmados: <strong class="text-success">{{ number_format($confirmedRevenue, 0, ',', '.') }} Kz</strong> ({{ $confirmedPaymentsPercent }}%)
                                &bull; Pendentes: <strong class="text-warning">{{ number_format($pendingPaymentsAmount, 0, ',', '.') }} Kz</strong>
                            </small>
                        </div>
                        <a href="{{ route('payment.index') }}" class="cf-link-inline" aria-label="Ver todos os pagamentos">
                            <span class="d-none d-sm-inline">Tesouraria</span> <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="cf-dashboard-table-wrap">
                            <table class="table table-hover cf-dashboard-table custom-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Factura</th>
                                        <th>Candidato</th>
                                        <th>Montante</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentPayments as $payment)
                                        <tr>
                                            <td data-label="Factura">
                                                <a href="{{ route('payment.show', $payment->id) }}" class="badge light badge-primary font-w600 text-decoration-none">
                                                    {{ $payment->invoice_number }}
                                                </a>
                                            </td>
                                            <td data-label="Candidato">
                                                <div class="cf-table-cell-text text-truncate">
                                                    <strong>{{ $payment->enrollment->name ?? 'N/A' }}</strong>
                                                </div>
                                                <small class="text-muted">{{ $payment->payment_type ?: \App\Models\Payment::TYPE_TUITION }}</small>
                                            </td>
                                            <td data-label="Montante">
                                                <strong>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</strong>
                                            </td>
                                            <td data-label="Estado">
                                                <span class="badge light {{ $payment->statusBadgeClass() }}">
                                                    {{ $payment->status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                <i class="fa fa-info-circle me-1"></i> Nenhum pagamento registado até ao momento.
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
