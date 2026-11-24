{{--
    Vista: Painel de Controlo Principal (admin/dashboard/index.blade.php)
    Design System: Academia SaaS — Layout fiel à referência visual com suporte
    completo a Desktop, Tablet, Mobile e Modo Escuro, sem CSS/JS inline.
--}}
@extends('layout.main')

@section('title', 'Dashboard')

@section('content')
@php
    $hour = (int) now()->format('H');
    $greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');
    $featuredRevenue = $currentMonthRevenue > 0 ? $currentMonthRevenue : $confirmedRevenue;
@endphp
<div class="content-body">
    <div class="container-fluid">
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

        {{-- 1. Cabeçalho de Boas-Vindas (limpo e conciso) --}}
        <div class="cf-greeting-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 cf-animate-in">
            <div>
                <h2 class="cf-greeting-title mb-0">
                    {{ $greeting }}! <span class="cf-wave-emoji" aria-hidden="true">&#128075;</span>
                </h2>
                <p class="cf-greeting-subtitle cf-mobile-hide mb-0 mt-1">
                    Resumo da actividade do centro de formação.
                </p>
            </div>
            @if (Auth::user()?->canEdit())
                <div class="cf-greeting-actions d-flex flex-wrap gap-2">
                    <a href="{{ route('enrollment.create') }}" class="btn btn-primary btn-sm cf-pill-btn" aria-label="Nova Inscrição">
                        <i class="fa fa-plus me-1"></i><span>Inscrição</span>
                    </a>
                    <a href="{{ route('payment.create') }}" class="btn btn-outline-primary btn-sm cf-pill-btn" aria-label="Registar Pagamento">
                        <i class="fa fa-money me-1"></i><span>Pagamento</span>
                    </a>
                </div>
            @endif
        </div>

        {{-- 2. Linha 1: 4 Cartões KPI Principais (2x2 em mobile, 4 colunas em desktop) --}}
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
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                        <div class="cf-kpi-meta">
                            <span class="cf-kpi-label">Formandos</span>
                            <div class="cf-kpi-value" data-count-up="{{ $totalEnrollments }}">{{ $totalEnrollments }}</div>
                        </div>
                    </div>
                    <div class="cf-kpi-trend cf-trend-up">
                        <span>&uarr; {{ $totalTeachers }} formador(es)</span>
                    </div>
                </a>
            </div>

            <div class="col-6 col-xl-3">
                <a href="{{ route('registration.index') }}" class="cf-kpi-card cf-kpi-academia cf-stagger-3 h-100">
                    <div class="cf-kpi-top">
                        <div class="cf-kpi-badge-box cf-kpi-box-emerald">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="8.5" cy="7" r="4"></circle>
                                <line x1="20" y1="8" x2="20" y2="14"></line>
                                <line x1="23" y1="11" x2="17" y2="11"></line>
                            </svg>
                        </div>
                        <div class="cf-kpi-meta">
                            <span class="cf-kpi-label">Matrículas</span>
                            <div class="cf-kpi-value" data-count-up="{{ $totalRegistrations }}">{{ $totalRegistrations }}</div>
                        </div>
                    </div>
                    <div class="cf-kpi-trend cf-trend-up">
                        <span>&uarr; {{ $activeRegistrations }} confirmada(s)</span>
                    </div>
                </a>
            </div>

            <div class="col-6 col-xl-3">
                <a href="{{ route('payment.index') }}" class="cf-kpi-card cf-kpi-academia cf-stagger-4 h-100">
                    <div class="cf-kpi-top">
                        <div class="cf-kpi-badge-box cf-kpi-box-amber">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                <line x1="2" y1="10" x2="22" y2="10"></line>
                            </svg>
                        </div>
                        <div class="cf-kpi-meta">
                            <span class="cf-kpi-label">Receita</span>
                            <div class="cf-kpi-value cf-kpi-value-currency">{{ number_format($confirmedRevenue, 0, ',', '.') }} Kz</div>
                        </div>
                    </div>
                    <div class="cf-kpi-trend cf-trend-up">
                        <span>&uarr; {{ $confirmedPaymentsCount }} pago(s)</span>
                    </div>
                </a>
            </div>
        </div>

        {{-- 3. Linha 2: Receita (6 Meses) + Recentes + Turmas --}}
        <div class="row g-3 mb-4">
            {{-- Gráfico de Área Roxo: Receita dos Últimos 6 Meses --}}
            <div class="col-xl-5 col-lg-12">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="cf-section-icon-mini">
                                <i class="fa fa-bar-chart"></i>
                            </span>
                            <h5 class="card-title mb-0">Receita dos Últimos 6 Meses</h5>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="cf-revenue-pill">{{ number_format($featuredRevenue, 0, ',', '.') }} Kz</span>
                            <span class="cf-period-chip d-none d-sm-inline-flex">6 Meses</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="cf-chart-container cf-chart-skeleton" data-chart-wrap>
                            <canvas id="enrollmentRevenueChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Lista Compacta: Recentes --}}
            <div class="col-xl-4 col-lg-7">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="cf-section-icon-mini">
                                <i class="fa fa-users"></i>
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
                            <h5 class="card-title mb-0">Actividades / Turmas</h5>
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
                                <i class="fa fa-calendar-o me-1"></i> Nenhuma turma aberta ou em curso.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Linha 3: Distribuição por Curso + Taxa de Ocupação das Salas + Estado dos Pagamentos --}}
        <div class="row g-3 mb-4">
            {{-- Distribuição por Curso (Doughnut + Legenda Lateral com Percentagens) --}}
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
                                <li class="text-muted small">Sem dados de cursos registados.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Taxa de Ocupação das Salas (Anel Circular Verde SVG Animado) --}}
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

            {{-- Estado dos Pagamentos (Indicadores + Barra Segmentada Animada) --}}
            <div class="col-xl-4 col-md-12">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in h-100 mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Estado dos Pagamentos</h5>
                        <a href="{{ route('payment.index') }}" class="cf-link-inline">
                            Detalhes <i class="fa fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-between">
                        <ul class="cf-legend-list list-unstyled mb-3">
                            <li class="cf-legend-item">
                                <span class="cf-legend-name">
                                    <span class="cf-legend-dot cf-dot-emerald"></span>
                                    <span>Confirmados ({{ $confirmedPaymentsCount }})</span>
                                </span>
                                <strong class="cf-legend-pct">{{ $confirmedPaymentsPercent }}%</strong>
                            </li>
                            <li class="cf-legend-item">
                                <span class="cf-legend-name">
                                    <span class="cf-legend-dot cf-dot-amber"></span>
                                    <span>Pendentes ({{ $pendingPaymentsCount }})</span>
                                </span>
                                <strong class="cf-legend-pct">{{ $pendingPaymentsPercent }}%</strong>
                            </li>
                            <li class="cf-legend-item">
                                <span class="cf-legend-name">
                                    <span class="cf-legend-dot cf-dot-purple"></span>
                                    <span>Por Confirmar</span>
                                </span>
                                <strong class="cf-legend-pct">{{ number_format($pendingPaymentsAmount, 0, ',', '.') }} Kz</strong>
                            </li>
                        </ul>

                        <div class="cf-segmented-bar" aria-label="Proporção de pagamentos confirmados e pendentes">
                            <div class="cf-seg-fill cf-seg-emerald progress-bar" role="progressbar" data-progress="{{ $confirmedPaymentsPercent }}"></div>
                            <div class="cf-seg-fill cf-seg-amber progress-bar" role="progressbar" data-progress="{{ $pendingPaymentsPercent }}"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Acesso Rápido Operacional: Pagamentos Recentes & Turmas Activas --}}
        <div class="row g-3">
            <div class="col-xl-6">
                <div class="card cf-dashboard-card cf-academia-card cf-animate-in mb-0">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="card-title mb-0">Pagamentos Recentes</h5>
                        <a href="{{ route('payment.index') }}" class="cf-link-inline" aria-label="Ver todos os pagamentos">
                            <span class="d-none d-sm-inline">Ver todos</span> <i class="fa fa-arrow-right ms-1"></i>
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
                                                <small class="text-muted">{{ $payment->enrollment->course->name ?? 'N/A' }}</small>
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
                                        <th class="text-end">Pauta</th>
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
                                            <td data-label="Pauta" class="text-end">
                                                <a href="{{ route('room.printStudents', $room->id) }}" target="_blank" class="btn btn-outline-primary btn-xs">
                                                    <i class="fa fa-print me-1"></i> Pauta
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
        </div>
    </div>
</div>
@endsection
