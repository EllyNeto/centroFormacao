{{--
    Vista: Relatório de Formandos - Versão Imprimível A4 (admin/student/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados na listagem de formandos (pesquisa, curso, turma e ano lectivo).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Formandos</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('student.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar aos Formandos
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('student.report.export', request()->query()) }}" class="btn btn-secondary">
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
            <h1>Relatório Geral de Formandos</h1>
            <p>
                Curso: {{ $selectedCourseName }} &bull;
                Turma: {{ $selectedRoomName }} &bull;
                Ano Lectivo: {{ $filters['academic_year'] ?: 'Todos' }}
                @if ($filters['search'] !== '')
                    &bull; Pesquisa: &ldquo;{{ $filters['search'] }}&rdquo;
                @endif
            </p>
        </div>

        {{-- Faixa de indicadores globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Formandos</small>
                <strong>{{ $totals['total'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Turmas Abrangidas</small>
                <strong>{{ $totals['rooms'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Masculino</small>
                <strong>{{ $totals['male'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Feminino</small>
                <strong>{{ $totals['female'] }}</strong>
            </div>
        </div>

        {{-- Tabela detalhada de formandos --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Nº Estudante</th>
                        <th>Formando</th>
                        <th>Documento</th>
                        <th>Curso</th>
                        <th>Turma</th>
                        <th>Contacto</th>
                        <th class="text-center">Ano Lectivo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $index => $student)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td><strong>{{ $student->student_number ?: $student->formattedCode() }}</strong></td>
                            <td>{{ $student->enrollment->name ?? 'N/A' }}</td>
                            <td>{{ $student->enrollment ? $student->enrollment->formattedDocument() : '-' }}</td>
                            <td>{{ $student->enrollment->course->name ?? 'N/A' }}</td>
                            <td>{{ $student->room->name ?? 'N/A' }}</td>
                            <td>{{ $student->enrollment->phone ?? '-' }}</td>
                            <td class="text-center">{{ $student->academic_year }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">Nenhum formando encontrado para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Distribuição por Curso --}}
        @if ($courseStats->isNotEmpty())
            <h3 class="doc-section-heading">Distribuição por Curso</h3>
            <div class="doc-table-wrap">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Curso</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Masculino</th>
                            <th class="text-center">Feminino</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($courseStats as $courseRow)
                            <tr>
                                <td><strong>{{ $courseRow['course_name'] }}</strong></td>
                                <td class="text-center">{{ $courseRow['count'] }}</td>
                                <td class="text-center">{{ $courseRow['male'] }}</td>
                                <td class="text-center">{{ $courseRow['female'] }}</td>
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
