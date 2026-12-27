{{--
    Vista: Relatório de Formadores - Versão Imprimível A4 (admin/teacher/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados na listagem de formadores (pesquisa, especialização, género e alocação).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Formadores</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('teacher.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar aos Formadores
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('teacher.report.export', request()->query()) }}" class="btn btn-secondary">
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
            <h1>Relatório Geral de Formadores</h1>
            <p>
                Especialização: {{ $filters['specialization'] ?: 'Todas' }} &bull;
                Género: {{ $filters['gender'] ?: 'Todos' }} &bull;
                Alocação: {{ $filters['allocation'] === 'with_rooms' ? 'Com Turmas' : ($filters['allocation'] === 'without_rooms' ? 'Sem Turmas' : 'Todos') }}
                @if ($filters['search'] !== '')
                    &bull; Pesquisa: &ldquo;{{ $filters['search'] }}&rdquo;
                @endif
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Formadores</small>
                <strong>{{ $totals['total'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Masculino</small>
                <strong>{{ $totals['male'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Feminino</small>
                <strong>{{ $totals['female'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Com Turmas Alocadas</small>
                <strong>{{ $totals['with_rooms'] }}</strong>
            </div>
        </div>

        {{-- Tabela detalhada de formadores --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Formador</th>
                        <th>Documento</th>
                        <th class="text-center">Género</th>
                        <th>Contacto</th>
                        <th>Especializações</th>
                        <th class="text-center">Turmas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($teachers as $index => $teacher)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $teacher->name }}</strong>
                                @if ($teacher->email)
                                    <br><small>{{ $teacher->email }}</small>
                                @endif
                            </td>
                            <td>{{ $teacher->formattedDocument() }}</td>
                            <td class="text-center">{{ $teacher->gender ?: '-' }}</td>
                            <td>{{ $teacher->phone ?: '-' }}</td>
                            <td>{{ implode(', ', $teacher->specializations()) ?: '-' }}</td>
                            <td class="text-center">{{ $teacher->rooms_count ?? 0 }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">Nenhum formador encontrado para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Distribuição por Género --}}
        <h3 class="doc-section-heading">Distribuição por Género</h3>
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>Género</th>
                        <th class="text-center">Total de Formadores</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($genderStats as $genderRow)
                        <tr>
                            <td><strong>{{ $genderRow['gender'] }}</strong></td>
                            <td class="text-center">{{ $genderRow['count'] }}</td>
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
