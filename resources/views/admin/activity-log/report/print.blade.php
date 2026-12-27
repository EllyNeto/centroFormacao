{{--
    Vista: Relatório de Logs de Actividade - Versão Imprimível A4 (admin/activity-log/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados no histórico de actividade (pesquisa, módulo, utilizador e datas).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Logs de Actividade</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('activity-log.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar aos Logs
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('activity-log.report.export', request()->query()) }}" class="btn btn-secondary">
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
            <h1>Relatório de Registo de Actividades</h1>
            <p>
                Módulo: {{ $filters['module'] ?: 'Todos' }} &bull;
                Utilizador: {{ $selectedUserName }}
                @if ($filters['date_from'] !== '' || $filters['date_to'] !== '')
                    &bull; Período: {{ $filters['date_from'] ?: '...' }} a {{ $filters['date_to'] ?: '...' }}
                @endif
                @if ($filters['search'] !== '')
                    &bull; Pesquisa: &ldquo;{{ $filters['search'] }}&rdquo;
                @endif
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Registos</small>
                <strong>{{ $totals['total'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Módulos Auditados</small>
                <strong>{{ $totals['modules'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Utilizadores Envolvidos</small>
                <strong>{{ $totals['users'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Autenticações</small>
                <strong>{{ $totals['auth'] }}</strong>
            </div>
        </div>

        {{-- Tabela detalhada de registos de auditoria --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Data / Hora</th>
                        <th>Utilizador</th>
                        <th>Módulo / Acção</th>
                        <th>Descrição</th>
                        <th>Origem (IP)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $index => $log)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '-' }}</td>
                            <td>
                                <strong>{{ $log->actorName() }}</strong>
                                <br><small>{{ $log->actorRoleLabel() }}</small>
                            </td>
                            <td>
                                <strong>{{ $log->actionLabel() }}</strong>
                                <br><small>{{ $log->module }}</small>
                            </td>
                            <td>
                                {{ $log->description }}
                                @if ($log->subject_label)
                                    <br><small>Alvo: {{ $log->subject_label }}</small>
                                @endif
                            </td>
                            <td>{{ $log->ip_address ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">Nenhum registo de actividade encontrado para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Distribuição por Módulo --}}
        @if ($moduleStats->isNotEmpty())
            <h3 class="doc-section-heading">Distribuição por Módulo</h3>
            <div class="doc-table-wrap">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Módulo</th>
                            <th class="text-center">Total de Registos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($moduleStats as $moduleRow)
                            <tr>
                                <td><strong>{{ $moduleRow['module'] }}</strong></td>
                                <td class="text-center">{{ $moduleRow['count'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Bloco de assinaturas e carimbo oficial --}}
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Administração / Auditoria</div>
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
