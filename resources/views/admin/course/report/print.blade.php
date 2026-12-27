{{--
    Vista: Relatório de Cursos - Versão Imprimível A4 (admin/course/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados na listagem de cursos (pesquisa, área, duração e estado).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Cursos</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('course.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar aos Cursos
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('course.report.export', request()->query()) }}" class="btn btn-secondary">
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
        @php
            $areaLabels = [
                'tecnologia' => 'Tecnologia',
                'administracao' => 'Administração',
                'diversos' => 'Diversos',
            ];
            $durationUnitLabels = [
                'weeks' => 'Semanas',
                'months' => 'Meses',
            ];
        @endphp
        <div class="doc-header">
            <h2>Centro de Formação Profissional</h2>
            <h1>Relatório Geral de Cursos</h1>
            <p>
                Área: {{ $filters['area'] !== '' ? ($areaLabels[$filters['area']] ?? $filters['area']) : 'Todas' }} &bull;
                Estado: {{ $filters['status'] === '1' ? 'Activo' : ($filters['status'] === '0' ? 'Inactivo' : 'Todos') }} &bull;
                Duração: {{ $filters['duration_unit'] !== '' ? ($durationUnitLabels[$filters['duration_unit']] ?? $filters['duration_unit']) : 'Todas' }}
                @if ($filters['search'] !== '')
                    &bull; Pesquisa: &ldquo;{{ $filters['search'] }}&rdquo;
                @endif
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Cursos</small>
                <strong>{{ $totals['total'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Cursos Activos</small>
                <strong>{{ $totals['active'] }}</strong>
            </div>
            <div class="kpi-box kpi-box-danger">
                <small>Cursos Inactivos</small>
                <strong>{{ $totals['inactive'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Valor Médio</small>
                <strong>{{ number_format($totals['average_value'], 2, ',', '.') }} Kz</strong>
            </div>
        </div>

        {{-- Tabela detalhada de cursos --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Curso</th>
                        <th>Área Formativa</th>
                        <th class="text-center">Carga Horária</th>
                        <th class="text-right">Valor</th>
                        <th class="text-center">Turmas</th>
                        <th class="text-center">Inscrições</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($courses as $index => $course)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td><strong>{{ $course->name }}</strong></td>
                            <td>{{ $course->areaLabel() }}</td>
                            <td class="text-center">{{ $course->formattedDuration() }}</td>
                            <td class="text-right"><strong>{{ number_format((float) $course->value, 2, ',', '.') }} Kz</strong></td>
                            <td class="text-center">{{ $course->rooms_count ?? 0 }}</td>
                            <td class="text-center">{{ $course->enrollments_count ?? 0 }}</td>
                            <td class="text-center">{{ $course->status ? 'Activo' : 'Inactivo' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">Nenhum curso encontrado para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Distribuição por Área Formativa --}}
        <h3 class="doc-section-heading">Distribuição por Área Formativa</h3>
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>Área Formativa</th>
                        <th class="text-center">Total</th>
                        <th class="text-center">Activos</th>
                        <th class="text-center">Inactivos</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($areaStats as $areaRow)
                        <tr>
                            <td><strong>{{ $areaRow['area_label'] }}</strong></td>
                            <td class="text-center">{{ $areaRow['total'] }}</td>
                            <td class="text-center">{{ $areaRow['active'] }}</td>
                            <td class="text-center">{{ $areaRow['inactive'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Bloco de assinaturas e carimbo oficial --}}
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Coordenação Pedagógica</div>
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
