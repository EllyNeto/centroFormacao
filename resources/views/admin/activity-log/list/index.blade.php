{{--
    Vista: Histórico de Actividade / Logs de Utilizador (admin/activity-log/list/index.blade.php)
    Exclusiva para Administradores. Design System Academia SaaS — Zero CSS/JS inline.
--}}
@extends('layout.main')

@section('title', 'Logs de Utilizador')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        {{-- 1. Métricas Rápidas --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Total de Registos</small>
                        <h4 class="mb-0 font-w700 text-primary">{{ $totalLogsCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-primary">
                        <i class="fa fa-history"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Registados Hoje</small>
                        <h4 class="mb-0 font-w700 text-success">{{ $todayLogsCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-success">
                        <i class="fa fa-calendar-check"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Autenticações</small>
                        <h4 class="mb-0 font-w700 text-info">{{ $authLogsCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-info">
                        <i class="fa fa-right-to-bracket"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Contas e Acessos</small>
                        <h4 class="mb-0 font-w700 text-secondary">{{ $userModuleLogsCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-secondary">
                        <i class="fa fa-user-shield"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Cartão Principal da Tabela --}}
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                        <div>
                            <h4 class="card-title mb-0">Histórico de Actividade dos Utilizadores</h4>
                            <small class="text-muted">Registo cronológico de sessões, gestão de utilizadores e operações críticas</small>
                        </div>
                        <a href="{{ route('user.index') }}" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-users me-1"></i> Utilizadores
                        </a>
                    </div>

                    <div class="card-body p-4">
                        {{-- Barra de Filtros --}}
                        <form action="{{ route('activity-log.index') }}" method="GET" class="row g-2 align-items-end mb-4 p-3 border rounded bg-light">
                            {{-- Campos de campos de entrada e selectores para filtragem dos registos --}}
                            <div class="col-12 col-md-6 col-lg-3">
                                <label for="search" class="form-label small font-w600 text-muted mb-1">Pesquisar</label>
                                <input
                                    type="text"
                                    name="search"
                                    id="search"
                                    class="form-control form-control-sm"
                                    value="{{ $search }}"
                                    placeholder="Descrição, utilizador, alvo ou IP..."
                                >
                            </div>

                            <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                                <label for="module_filter" class="form-label small font-w600 text-muted mb-1">Módulo</label>
                                <select name="module" id="module_filter" class="form-control form-control-sm select2-select">
                                    <option value="">Todos os Módulos</option>
                                    @foreach ($modules as $moduleOption)
                                        <option value="{{ $moduleOption }}" {{ $moduleFilter === $moduleOption ? 'selected' : '' }}>
                                            {{ $moduleOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                                <label for="user_filter" class="form-label small font-w600 text-muted mb-1">Utilizador</label>
                                <select name="user_id" id="user_filter" class="form-control form-control-sm select2-select">
                                    <option value="">Todos</option>
                                    @foreach ($users as $userOption)
                                        <option value="{{ $userOption->id }}" {{ (int) $userFilter === (int) $userOption->id ? 'selected' : '' }}>
                                            {{ $userOption->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-6 col-md-3 col-lg-2">
                                <label for="date_from" class="form-label small font-w600 text-muted mb-1">Desde</label>
                                <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                            </div>

                            <div class="col-6 col-md-3 col-lg-1">
                                <label for="date_to" class="form-label small font-w600 text-muted mb-1">Até</label>
                                <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                            </div>

                            <div class="col-12 col-lg-2 d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="fa fa-filter me-1"></i> Filtrar
                                </button>
                                @if ($search !== '' || $moduleFilter !== '' || $userFilter !== null || $dateFrom !== '' || $dateTo !== '')
                                    <a href="{{ route('activity-log.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpar filtros" aria-label="Limpar filtros">
                                        <i class="fa fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </form>

                        {{-- Tabela de Auditoria --}}
                        <div class="table-responsive">
                            <table class="table table-hover style-1 custom-table cf-mobile-cards mb-0">
                                <thead>
                                    <tr>
                                        <th>Data / Hora</th>
                                        <th>Utilizador</th>
                                        <th>Módulo / Acção</th>
                                        <th>Descrição</th>
                                        <th>Origem (IP)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($logs as $log)
                                        <tr>
                                            <td data-label="Data / Hora" class="text-nowrap">
                                                <div class="cf-cell-content">
                                                    <strong class="d-block text-dark">{{ $log->created_at ? $log->created_at->format('d/m/Y') : '-' }}</strong>
                                                    <small class="text-muted">{{ $log->created_at ? $log->created_at->format('H:i:s') : '' }}</small>
                                                </div>
                                            </td>

                                            <td data-label="Utilizador">
                                                <div class="cf-cell-content">
                                                    <strong class="d-block text-dark">{{ $log->actorName() }}</strong>
                                                    <small class="text-muted">{{ $log->actorRoleLabel() }}</small>
                                                </div>
                                            </td>

                                            <td data-label="Módulo / Acção">
                                                <div class="cf-cell-content">
                                                    <span class="badge light {{ $log->actionBadgeClass() }} mb-1">
                                                        {{ $log->actionLabel() }}
                                                    </span>
                                                    <small class="d-block text-muted">{{ $log->module }}</small>
                                                </div>
                                            </td>

                                            <td data-label="Descrição">
                                                <div class="cf-cell-content">
                                                    <span class="text-dark d-block">{{ $log->description }}</span>
                                                    @if ($log->subject_label)
                                                        <small class="text-muted">Alvo: {{ $log->subject_label }}</small>
                                                    @endif
                                                </div>
                                            </td>

                                            <td data-label="Origem (IP)" class="text-nowrap">
                                                <span class="text-muted small">{{ $log->ip_address ?: '-' }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">
                                                <i class="fa fa-info-circle me-1"></i> Nenhum registo de actividade encontrado.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Paginação preservando os filtros aplicados na query string --}}
                        @if ($logs instanceof \Illuminate\Pagination\LengthAwarePaginator && $logs->hasPages())
                            <div class="card-footer bg-white border-top">
                                {{ $logs->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
