{{--
    Vista: Relatório de Turmas - Versão Imprimível A4 (admin/room/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados na listagem de turmas (curso, formador, turno, estado e pesquisa).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Turmas</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('room.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar às Turmas
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('room.report.export', request()->query()) }}" class="btn btn-secondary">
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
            <h1>Relatório Geral de Turmas</h1>
            <p>
                Curso: {{ $selectedCourseName }} &bull;
                Formador: {{ $selectedTeacherName }} &bull;
                Turno: {{ $filters['shift'] ?: 'Todos' }} &bull;
                Estado: {{ $filters['status'] ?: 'Todos' }}
                @if ($filters['search'] !== '')
                    &bull; Pesquisa: &ldquo;{{ $filters['search'] }}&rdquo;
                @endif
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Turmas</small>
                <strong>{{ $totals['total'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Abertas / Em Curso</small>
                <strong>{{ $totals['active_rooms'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Formandos Confirmados</small>
                <strong>{{ $totals['confirmed_students'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Capacidade Total</small>
                <strong>{{ $totals['total_capacity'] }} lugares</strong>
            </div>
        </div>

        {{-- Tabela detalhada de turmas --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Turma</th>
                        <th>Curso</th>
                        <th>Formador</th>
                        <th class="text-center">Sala</th>
                        <th class="text-center">Turno</th>
                        <th class="text-center">Ocupação</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rooms as $index => $room)
                        @php
                            $confirmed = (int) ($room->confirmed_registrations_count ?? 0);
                            $pending = (int) ($room->pending_registrations_count ?? 0);
                            $capacity = (int) $room->max_capacity;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td><strong>{{ $room->name }}</strong></td>
                            <td>{{ $room->course->name ?? 'N/A' }}</td>
                            <td>{{ $room->teacher->name ?? 'Não atribuído' }}</td>
                            <td class="text-center">{{ $room->classroom ? 'Sala ' . $room->classroom->number_of_classroom : 'N/D' }}</td>
                            <td class="text-center">{{ $room->shift }}</td>
                            <td class="text-center">
                                <strong>{{ $confirmed }}/{{ $capacity }}</strong>
                                @if ($pending > 0)
                                    <br><small>+{{ $pending }} pend.</small>
                                @endif
                            </td>
                            <td class="text-center">{{ $room->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">Nenhuma turma encontrada para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Distribuição por Estado --}}
        <h3 class="doc-section-heading">Distribuição por Estado</h3>
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>Estado</th>
                        <th class="text-center">Total de Turmas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($statusStats as $statusRow)
                        <tr>
                            <td><strong>{{ $statusRow['status'] }}</strong></td>
                            <td class="text-center">{{ $statusRow['count'] }}</td>
                        </tr>
                    @endforeach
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
                        <th class="text-center">Total de Turmas</th>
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
