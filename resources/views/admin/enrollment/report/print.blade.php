{{--
    Vista: Relatório de Inscrições - Versão Imprimível A4 (admin/enrollment/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados na listagem de inscrições (curso, estado e turno).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Inscrições</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('enrollment.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar às Inscrições
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('enrollment.report.export', request()->query()) }}" class="btn btn-secondary">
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
            <h1>Relatório Geral de Inscrições</h1>
            <p>
                Curso: {{ $selectedCourseName }} &bull;
                Estado: {{ $filters['status'] ?: 'Todos' }} &bull;
                Turno: {{ $filters['shift'] ?: 'Todos' }} &bull;
                Ano: {{ $filters['year'] ?: 'Todos' }}
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Inscrições</small>
                <strong>{{ $totals['total'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Matriculados</small>
                <strong>{{ $totals['enrolled'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Pagos</small>
                <strong>{{ $totals['paid'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Pendentes</small>
                <strong>{{ $totals['pending'] }}</strong>
            </div>
        </div>

        {{-- Tabela detalhada de inscrições --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Código</th>
                        <th>Candidato</th>
                        <th>Documento</th>
                        <th>Contacto</th>
                        <th>Curso</th>
                        <th class="text-center">Turno</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Data</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enrollments as $index => $enrollment)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td><strong>{{ $enrollment->formattedCode() }}</strong></td>
                            <td>{{ $enrollment->name }}</td>
                            <td>{{ $enrollment->formattedDocument() }}</td>
                            <td>{{ $enrollment->phone }}</td>
                            <td>{{ $enrollment->course->name ?? 'N/A' }}</td>
                            <td class="text-center">{{ $enrollment->shift }}</td>
                            <td class="text-center">{{ $enrollment->status }}</td>
                            <td class="text-center">{{ $enrollment->created_at ? $enrollment->created_at->format('d/m/Y') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center">Nenhuma inscrição encontrada para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Distribuição por Turno --}}
        <h3 class="doc-section-heading">Distribuição por Turno</h3>
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>Turno</th>
                        <th class="text-center">Total de Inscrições</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($shiftStats as $shiftRow)
                        <tr>
                            <td><strong>{{ $shiftRow['shift'] }}</strong></td>
                            <td class="text-center">{{ $shiftRow['count'] }}</td>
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
