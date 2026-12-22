{{--
    Vista: Relatório de Matrículas - Versão Imprimível A4 (admin/registration/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados na listagem de matrículas (estado, turma e ano lectivo).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Matrículas</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('registration.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar às Matrículas
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('registration.report.export', request()->query()) }}" class="btn btn-secondary">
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
            <h1>Relatório Geral de Matrículas</h1>
            <p>
                Estado: {{ $filters['status'] ?: 'Todos' }} &bull;
                Turma: {{ $selectedRoomName }} &bull;
                Ano Lectivo: {{ $filters['academic_year'] ?: 'Todos' }}
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Matrículas</small>
                <strong>{{ $totals['total'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Activos</small>
                <strong>{{ $totals['active'] }}</strong>
            </div>
            <div class="kpi-box kpi-box-danger">
                <small>Desactivados</small>
                <strong>{{ $totals['disabled'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Pagamento Confirmado</small>
                <strong>{{ $totals['paid'] }}</strong>
            </div>
        </div>

        {{-- Tabela detalhada de matrículas --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>ID</th>
                        <th>Candidato</th>
                        <th>Curso</th>
                        <th>Turma</th>
                        <th class="text-center">Ano Lectivo</th>
                        <th class="text-center">Pagamento</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registrations as $index => $registration)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td><strong>{{ $registration->formattedCode() }}</strong></td>
                            <td>{{ $registration->enrollment->name ?? 'N/A' }}</td>
                            <td>{{ $registration->enrollment->course->name ?? 'N/A' }}</td>
                            <td>{{ $registration->room->name ?? 'N/A' }}</td>
                            <td class="text-center">{{ $registration->academic_year }}</td>
                            <td class="text-center">{{ $registration->enrollment?->paymentStatusLabel() ?? 'Por Pagar' }}</td>
                            <td class="text-center">{{ $registration->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">Nenhuma matrícula encontrada para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Resumo por Turma --}}
        @if ($roomStats->isNotEmpty())
            <h3 class="doc-section-heading">Distribuição por Turma</h3>
            <div class="doc-table-wrap">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Turma</th>
                            <th>Curso</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Activos</th>
                            <th class="text-center">Desactivados</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roomStats as $roomRow)
                            <tr>
                                <td><strong>{{ $roomRow['room_name'] }}</strong></td>
                                <td>{{ $roomRow['course_name'] }}</td>
                                <td class="text-center">{{ $roomRow['total'] }}</td>
                                <td class="text-center">{{ $roomRow['active'] }}</td>
                                <td class="text-center">{{ $roomRow['disabled'] }}</td>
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
