{{--
    Vista: Relatório de Matrículas e Adesão aos Cursos (admin/report/course-adoption/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Relatório de Adesão aos Cursos')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        {{-- Dados JSON serializados para os gráficos de Chart.js em report-charts.js --}}
        <div id="courseAdoptionChartData" class="d-none" data-chart='@json($chartData)'></div>

        {{-- 1. Cabeçalho e Barra de Filtros --}}
        <div class="card mb-4">
            <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2 border-bottom">
                <h4 class="card-title mb-0">Relatórios</h4>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('report.courseAdoption.print', request()->query()) }}" target="_blank" class="btn btn-outline-primary btn-sm" aria-label="Imprimir relatório">
                        <i class="fa fa-print me-1"></i> Imprimir
                    </a>
                    <a href="{{ route('report.courseAdoption.export', request()->query()) }}" class="btn btn-success btn-sm" aria-label="Exportar CSV">
                        <i class="fa fa-file-csv me-1"></i> CSV
                    </a>
                </div>
            </div>

            {{-- Formulário de filtros (ano lectivo, curso, turno, género e intervalo de datas) --}}
            <div class="card-body p-4">
                <form action="{{ route('report.courseAdoption') }}" method="GET" class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-md-4 col-xl-2">
                        <label for="academic_year" class="form-label small font-w600 text-muted mb-1">Ano Lectivo</label>
                        <select name="academic_year" id="academic_year" class="form-control form-control-sm select2-select">
                            <option value="">Todos</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year }}" {{ $filters['academic_year'] === $year ? 'selected' : '' }}>
                                    {{ $year }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                        <label for="course_id" class="form-label small font-w600 text-muted mb-1">Curso</label>
                        <select name="course_id" id="course_id" class="form-control form-control-sm select2-select">
                            <option value="">Todos os Cursos</option>
                            @foreach ($allCourses as $course)
                                <option value="{{ $course->id }}" {{ (int) $filters['course_id'] === (int) $course->id ? 'selected' : '' }}>
                                    {{ $course->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-xl-2">
                        <label for="shift" class="form-label small font-w600 text-muted mb-1">Turno</label>
                        <select name="shift" id="shift" class="form-control form-control-sm select2-select">
                            <option value="">Todos</option>
                            @foreach ($shifts as $shiftOption)
                                <option value="{{ $shiftOption }}" {{ $filters['shift'] === $shiftOption ? 'selected' : '' }}>
                                    {{ $shiftOption }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-xl-2">
                        <label for="gender" class="form-label small font-w600 text-muted mb-1">Género</label>
                        <select name="gender" id="gender" class="form-control form-control-sm select2-select">
                            <option value="">Todos</option>
                            @foreach ($genders as $genderOption)
                                <option value="{{ $genderOption }}" {{ ($filters['gender'] ?? '') === $genderOption ? 'selected' : '' }}>
                                    {{ $genderOption }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-xl-2">
                        <label for="start_date" class="form-label small font-w600 text-muted mb-1">Data Início</label>
                        <input type="date" name="start_date" id="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] }}">
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-xl-2">
                        <label for="end_date" class="form-label small font-w600 text-muted mb-1">Data Fim</label>
                        <input type="date" name="end_date" id="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] }}">
                    </div>

                    <div class="col-12 col-sm-6 col-md-4 col-xl-1 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1" title="Aplicar filtros">
                            <i class="fa fa-filter"></i>
                            <span class="d-xl-none ms-1">Filtrar</span>
                        </button>
                        @if (array_filter($filters))
                            <a href="{{ route('report.courseAdoption') }}" class="btn btn-outline-secondary btn-sm" title="Limpar filtros">
                                <i class="fa fa-times"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- 2. Cartões KPI Executivos (2x2 em mobile, 4 colunas em desktop) --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Inscrições</small>
                        <h4 class="mb-0 font-w700 text-primary">{{ $totals['enrollments_count'] }}</h4>
                        <small class="text-muted cf-mobile-hide">{{ $totals['rooms_count'] }} turma(s)</small>
                    </div>
                    <div class="payment-metric-icon payment-icon-primary">
                        <i class="fa fa-clipboard-list"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Confirmadas</small>
                        <h4 class="mb-0 font-w700 text-success">{{ $totals['confirmed_registrations'] }}</h4>
                        <small class="text-muted cf-mobile-hide"><strong>{{ number_format($totals['conversion_rate'], 1, ',', '.') }}%</strong> conversão</small>
                    </div>
                    <div class="payment-metric-icon payment-icon-success">
                        <i class="fa fa-check-circle"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Pendentes</small>
                        <h4 class="mb-0 font-w700 text-warning">{{ $totals['pending_registrations'] }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-warning">
                        <i class="fa fa-hourglass-half"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Receita</small>
                        <h4 class="mb-0 font-w700 text-success">{{ number_format($totals['confirmed_revenue'], 2, ',', '.') }} Kz</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-success">
                        <i class="fa fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Gráficos Analíticos --}}
        <div class="row g-3 mb-4">
            {{-- Gráfico principal de barras/colunas por curso --}}
            <div class="col-xl-8">
                <div class="card cf-dashboard-card h-100 mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Adesão por Curso</h5>
                    </div>
                    <div class="card-body">
                        <div class="cf-chart-container cf-chart-container-tall">
                            <canvas id="courseAdoptionBarChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Painel lateral: resumo por turno, género e tendência dos últimos 6 meses --}}
            <div class="col-xl-4">
                <div class="card cf-dashboard-card h-100 mb-0">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Por Turno</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Turno</th>
                                        <th class="text-center">Inscrições</th>
                                        <th class="text-center">Confirmadas</th>
                                        <th class="text-center">Pendentes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($shiftStats as $shiftRow)
                                        <tr>
                                            <td><span class="badge light badge-info">{{ $shiftRow['shift'] }}</span></td>
                                            <td class="text-center font-w600">{{ $shiftRow['enrollments'] }}</td>
                                            <td class="text-center text-success font-w700">{{ $shiftRow['confirmed'] }}</td>
                                            <td class="text-center text-warning font-w600">{{ $shiftRow['pending'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <hr class="my-3">
                        <h6 class="font-w600 text-muted small text-uppercase mb-2">Distribuição por Género (Homens vs. Mulheres)</h6>
                        <div class="d-flex justify-content-between small mb-1">
                            <span><i class="fa fa-mars text-primary me-1"></i>Homens: <strong>{{ $genderStats['male_count'] }}</strong></span>
                            <strong>{{ number_format($genderStats['male_percentage'], 1, ',', '.') }}%</strong>
                        </div>
                        <div class="d-flex justify-content-between small mb-2">
                            <span><i class="fa fa-venus text-info me-1"></i>Mulheres: <strong>{{ $genderStats['female_count'] }}</strong></span>
                            <strong>{{ number_format($genderStats['female_percentage'], 1, ',', '.') }}%</strong>
                        </div>
                        @if ($genderStats['unspecified_count'] > 0)
                            <small class="text-muted d-block mb-2">Não especificado: {{ $genderStats['unspecified_count'] }}</small>
                        @endif
                        <div class="progress cf-progress-thin mb-3">
                            <div class="progress-bar bg-primary" role="progressbar" data-progress="{{ $genderStats['male_percentage'] }}" aria-label="Taxa de homens {{ $genderStats['male_percentage'] }}%"></div>
                            <div class="progress-bar bg-info" role="progressbar" data-progress="{{ $genderStats['female_percentage'] }}" aria-label="Taxa de mulheres {{ $genderStats['female_percentage'] }}%"></div>
                        </div>

                        <hr class="my-3">
                        <h6 class="font-w600 text-muted small text-uppercase mb-2">Evolução Recente (6 Meses)</h6>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Mês</th>
                                        <th class="text-center">Inscrições</th>
                                        <th class="text-center">Confirmadas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($monthlyTrend as $monthRow)
                                        <tr>
                                            <td>{{ $monthRow['label'] }}</td>
                                            <td class="text-center">{{ $monthRow['enrollments'] }}</td>
                                            <td class="text-center text-success font-w600">{{ $monthRow['confirmed'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Tabela Detalhada de Adesão por Curso --}}
        <div class="card">
            <div class="card-header px-4 py-3 border-bottom">
                <h5 class="card-title mb-0">Desempenho por Curso</h5>
            </div>
            {{-- Formulário de filtros (ano lectivo, curso, turno, género e intervalo de datas) --}}
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover style-1 custom-table cf-mobile-cards mb-0">
                        <thead>
                            <tr>
                                <th>Curso</th>
                                <th class="text-center">Turmas</th>
                                <th class="text-center">Inscrições</th>
                                <th class="text-center">Género (H / M)</th>
                                <th class="text-center">Confirmadas</th>
                                <th class="text-center">Pendentes</th>
                                <th class="text-center">Taxa Conversão</th>
                                <th>Quota de Adesão</th>
                                <th class="text-end">Receita Confirmada</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($courseMetrics as $row)
                                <tr>
                                    <td data-label="Curso">
                                        <div class="cf-cell-content">
                                            <a href="{{ route('course.show', $row['course_id']) }}" class="font-w600 text-dark text-decoration-none d-block">
                                                {{ $row['course_name'] }}
                                            </a>
                                            <small class="text-muted">Propina: {{ number_format($row['course_value'], 2, ',', '.') }} Kz</small>
                                        </div>
                                    </td>
                                    <td data-label="Turmas" class="text-center">{{ $row['rooms_count'] }}</td>
                                    <td data-label="Inscrições" class="text-center font-w600">{{ $row['enrollments_count'] }}</td>
                                    <td data-label="Género (H / M)" class="text-center">
                                        <small class="d-block"><strong>H:</strong> {{ $row['male_count'] }} ({{ number_format($row['male_percentage'], 1, ',', '.') }}%)</small>
                                        <small class="d-block text-muted"><strong>M:</strong> {{ $row['female_count'] }} ({{ number_format($row['female_percentage'], 1, ',', '.') }}%)</small>
                                    </td>
                                    <td data-label="Confirmadas" class="text-center">
                                        <span class="badge light badge-success font-w700">{{ $row['confirmed_registrations'] }}</span>
                                    </td>
                                    <td data-label="Pendentes" class="text-center">
                                        <span class="badge light badge-warning">{{ $row['pending_registrations'] }}</span>
                                    </td>
                                    <td data-label="Taxa Conversão" class="text-center">
                                        <strong>{{ number_format($row['conversion_rate'], 1, ',', '.') }}%</strong>
                                    </td>
                                    <td data-label="Quota de Adesão" class="cf-col-min-w-140">
                                        <div class="cf-progress-cell">
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span>{{ number_format($row['adoption_share'], 1, ',', '.') }}%</span>
                                            </div>
                                            <div class="progress cf-progress-thin">
                                                <div class="progress-bar bg-primary" role="progressbar" data-progress="{{ min(100, $row['adoption_share']) }}"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Receita Confirmada" class="text-end font-w700 text-success">
                                        {{ number_format($row['confirmed_revenue'], 2, ',', '.') }} Kz
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="fa fa-info-circle me-1"></i> Nenhum dado encontrado para os filtros aplicados.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($courseMetrics->isNotEmpty())
                            <tfoot class="table-light">
                                <tr class="font-w700">
                                    <td data-label="Resumo">TOTAL GERAL</td>
                                    <td data-label="Turmas" class="text-center">{{ $totals['rooms_count'] }}</td>
                                    <td data-label="Inscrições" class="text-center">{{ $totals['enrollments_count'] }}</td>
                                    <td data-label="Género" class="text-center">
                                        H: {{ $totals['male_count'] }} ({{ number_format($totals['male_percentage'], 1, ',', '.') }}%) · M: {{ $totals['female_count'] }} ({{ number_format($totals['female_percentage'], 1, ',', '.') }}%)
                                    </td>
                                    <td data-label="Confirmadas" class="text-center text-success">{{ $totals['confirmed_registrations'] }}</td>
                                    <td data-label="Pendentes" class="text-center text-warning">{{ $totals['pending_registrations'] }}</td>
                                    <td data-label="Conversão Global" class="text-center">{{ number_format($totals['conversion_rate'], 1, ',', '.') }}%</td>
                                    <td data-label="Quota">100,0%</td>
                                    <td data-label="Receita Total" class="text-end text-success">{{ number_format($totals['confirmed_revenue'], 2, ',', '.') }} Kz</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
