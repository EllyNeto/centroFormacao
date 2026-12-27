{{--
    Vista: Relatório de Salas de Aula - Versão Imprimível A4 (admin/classroom/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados na listagem de salas (pesquisa, capacidade mínima e alocação).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Salas de Aula</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('classroom.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar às Salas
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('classroom.report.export', request()->query()) }}" class="btn btn-secondary">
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
            <h1>Relatório Geral de Salas de Aula</h1>
            <p>
                Capacidade Mínima: {{ $filters['min_capacity'] !== null ? $filters['min_capacity'] . ' lugares' : 'Todas' }} &bull;
                Alocação: {{ $filters['occupancy'] === 'with_rooms' ? 'Com Turmas' : ($filters['occupancy'] === 'without_rooms' ? 'Sem Turmas' : 'Todas') }}
                @if ($filters['search'] !== '')
                    &bull; Pesquisa: &ldquo;{{ $filters['search'] }}&rdquo;
                @endif
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Salas</small>
                <strong>{{ $totals['total'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Capacidade Total</small>
                <strong>{{ $totals['total_capacity'] }} lugares</strong>
            </div>
            <div class="kpi-box">
                <small>Com Turmas Alocadas</small>
                <strong>{{ $totals['with_rooms'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Sem Turmas</small>
                <strong>{{ $totals['without_rooms'] }}</strong>
            </div>
        </div>

        {{-- Tabela detalhada de salas de aula --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Sala</th>
                        <th class="text-center">Capacidade</th>
                        <th class="text-center">Turmas Alocadas</th>
                        <th>Descrição</th>
                        <th class="text-center">Criada Em</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($classrooms as $index => $classroom)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td><strong>Sala {{ $classroom->number_of_classroom }}</strong></td>
                            <td class="text-center">{{ $classroom->capacity }} lugares</td>
                            <td class="text-center">{{ $classroom->rooms_count ?? 0 }}</td>
                            <td>{{ $classroom->description ?: '-' }}</td>
                            <td class="text-center">{{ $classroom->created_at ? $classroom->created_at->format('d/m/Y') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">Nenhuma sala de aula encontrada para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bloco de assinaturas e carimbo oficial --}}
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Coordenação Logística</div>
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
