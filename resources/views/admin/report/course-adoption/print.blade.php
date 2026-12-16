{{--
    Vista: Relatório de Adesão aos Cursos - Versão Imprimível A4 (admin/report/course-adoption/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando exactamente os filtros aplicados no ecrã do relatório (ano lectivo,
               curso, turno e intervalo de datas).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Adesão aos Cursos</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('report.courseAdoption', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar ao Relatório
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('report.courseAdoption.export', request()->query()) }}" class="btn btn-secondary">
                <i class="fa fa-file-csv"></i> Exportar CSV
            </a>
            <button type="button" id="btnPrintDocument" class="btn btn-primary">
                <i class="fa fa-print"></i> Imprimir / PDF
            </button>
        </div>
    </div>

    {{-- Folha A4 formatada do relatório para impressão --}}
    <div class="sheet">
        {{-- Cabeçalho institucional e resumo dos filtros aplicados --}}
        <div class="doc-header">
            <h2>Centro de Formação Profissional</h2>
            <h1>Relatório de Matrículas e Adesão aos Cursos</h1>
            <p>
                Ano Lectivo: {{ $filters['academic_year'] ?: 'Todos' }} &bull;
                Turno: {{ $filters['shift'] ?: 'Todos' }} &bull;
                Género: {{ $filters['gender'] ?: 'Todos' }} &bull;
                Período: {{ $filters['start_date'] ?: 'Início' }} a {{ $filters['end_date'] ?: 'Actual' }}
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Inscrições</small>
                <strong>{{ $totals['enrollments_count'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Matrículas Confirmadas</small>
                <strong>{{ $totals['confirmed_registrations'] }} ({{ number_format($totals['conversion_rate'], 1, ',', '.') }}%)</strong>
            </div>
            <div class="kpi-box">
                <small>Pendentes Pgto</small>
                <strong>{{ $totals['pending_registrations'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Receita Confirmada</small>
                <strong>{{ number_format($totals['confirmed_revenue'], 2, ',', '.') }} Kz</strong>
            </div>
        </div>

        {{-- Tabela consolidada de adesão, género, conversão e receita por curso --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>Curso</th>
                        <th class="text-center">Turmas</th>
                        <th class="text-center">Inscrições</th>
                        <th class="text-center">Homens / Mulheres</th>
                        <th class="text-center">Confirmadas</th>
                        <th class="text-center">Pendentes</th>
                        <th class="text-center">Conversão</th>
                        <th class="text-center">Quota</th>
                        <th class="text-right">Receita Confirmada</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($courseMetrics as $row)
                        <tr>
                            <td><strong>{{ $row['course_name'] }}</strong></td>
                            <td class="text-center">{{ $row['rooms_count'] }}</td>
                            <td class="text-center">{{ $row['enrollments_count'] }}</td>
                            <td class="text-center">H: {{ $row['male_count'] }} ({{ number_format($row['male_percentage'], 1, ',', '.') }}%) / M: {{ $row['female_count'] }} ({{ number_format($row['female_percentage'], 1, ',', '.') }}%)</td>
                            <td class="text-center"><strong>{{ $row['confirmed_registrations'] }}</strong></td>
                            <td class="text-center">{{ $row['pending_registrations'] }}</td>
                            <td class="text-center">{{ number_format($row['conversion_rate'], 1, ',', '.') }}%</td>
                            <td class="text-center">{{ number_format($row['adoption_share'], 1, ',', '.') }}%</td>
                            <td class="text-right">{{ number_format($row['confirmed_revenue'], 2, ',', '.') }} Kz</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center">Sem registos para o período seleccionado.</td>
                        </tr>
                    @endforelse
                    @if ($courseMetrics->isNotEmpty())
                        <tr class="table-total-row">
                            <td>TOTAL GERAL</td>
                            <td class="text-center">{{ $totals['rooms_count'] }}</td>
                            <td class="text-center">{{ $totals['enrollments_count'] }}</td>
                            <td class="text-center">H: {{ $totals['male_count'] }} ({{ number_format($totals['male_percentage'], 1, ',', '.') }}%) / M: {{ $totals['female_count'] }} ({{ number_format($totals['female_percentage'], 1, ',', '.') }}%)</td>
                            <td class="text-center">{{ $totals['confirmed_registrations'] }}</td>
                            <td class="text-center">{{ $totals['pending_registrations'] }}</td>
                            <td class="text-center">{{ number_format($totals['conversion_rate'], 1, ',', '.') }}%</td>
                            <td class="text-center">100,0%</td>
                            <td class="text-right">{{ number_format($totals['confirmed_revenue'], 2, ',', '.') }} Kz</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Tabela de distribuição de inscrições e matrículas por turno --}}
        <h3 class="doc-section-heading">Distribuição por Turno</h3>
        {{-- Tabela consolidada de adesão, género, conversão e receita por curso --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>Turno</th>
                        <th class="text-center">Inscrições</th>
                        <th class="text-center">Matrículas Confirmadas</th>
                        <th class="text-center">Matrículas Pendentes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($shiftStats as $shiftRow)
                        <tr>
                            <td><strong>{{ $shiftRow['shift'] }}</strong></td>
                            <td class="text-center">{{ $shiftRow['enrollments'] }}</td>
                            <td class="text-center">{{ $shiftRow['confirmed'] }}</td>
                            <td class="text-center">{{ $shiftRow['pending'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Bloco de assinaturas e carimbo oficial --}}
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Secretaria Académica</div>
                <small class="signature-name">Responsável de Emissão</small>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Direcção Geral</div>
                <small class="signature-name">Visto e Aprovação</small>
            </div>
        </div>

        {{-- Rodapé do documento impresso com data/hora de emissão --}}
        <div class="doc-footer">
            <span>Emitido em: {{ now()->format('d/m/Y \à\s H:i') }}</span>
            <span>Sistema Integrado de Gestão do Centro de Formação</span>
        </div>
    </div>
</body>
</html>
