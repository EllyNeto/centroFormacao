{{--
    Vista: Lista Nominal de Formandos por Turma (admin/room/details/listOfStudents.blade.php)
    Descrição: Folha A4 oficial para impressão/PDF de presenças da turma.
               Por defeito (`filter=confirmados`) exibe apenas matrículas confirmadas com
               pagamento validado; com `?filter=todos` inclui também matrículas pendentes.
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista Nominal de Formandos - {{ $room->name }}</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Normaliza filtro activo e contagens para exibição na folha A4 --}}
    @php
        $currentFilter = $filter ?? 'confirmados';
        $listRegistrations = $filteredRegistrations ?? ($room->relationLoaded('registrations') ? $room->registrations : collect());
        $totalConfirmed = $confirmedCount ?? $listRegistrations->count();
        $totalPending = $pendingCount ?? 0;
    @endphp

    {{-- Barra de Ferramentas Superior (Oculta na Impressão) --}}
    <div class="no-print-bar no-print">
        <div class="action-buttons-group">
            <a href="{{ route('room.show', $room->id) }}" class="btn btn-secondary">
                <i class="fa fa-arrow-left"></i> Voltar aos Detalhes
            </a>
            <a href="{{ route('room.index') }}" class="btn btn-secondary">
                <i class="fa fa-users"></i> Turmas
            </a>
        </div>
        <div class="action-buttons-group">
            <a href="{{ route('room.printStudents', ['id' => $room->id, 'filter' => 'confirmados']) }}"
               class="btn {{ $currentFilter === 'confirmados' ? 'btn-primary' : 'btn-secondary' }}">
                Confirmados ({{ $totalConfirmed }})
            </a>
            <a href="{{ route('room.printStudents', ['id' => $room->id, 'filter' => 'todos']) }}"
               class="btn {{ $currentFilter === 'todos' ? 'btn-primary' : 'btn-secondary' }}">
                Todos ({{ $totalConfirmed + $totalPending }})
            </a>
            <a href="{{ route('room.exportStudents', ['id' => $room->id, 'filter' => $currentFilter]) }}" class="btn btn-secondary">
                <i class="fa fa-file-csv"></i> CSV
            </a>
            <button type="button" id="btnPrintDocument" class="btn btn-primary">
                <i class="fa fa-print"></i> Imprimir Lista Nominal
            </button>
        </div>
    </div>

    {{-- Folha de Impressão Oficial --}}
    <div class="sheet">
        {{-- Cabeçalho institucional da pauta nominal --}}
        <div class="doc-header">
            <h2>Centro de Formação Profissional</h2>
            <h1>Lista Nominal de Formandos</h1>
            <p>
                Ano Lectivo: {{ date('Y') }} &bull;
                {{ $currentFilter === 'confirmados' ? 'Lista Oficial de Matrículas Confirmadas (Pagamento Validado)' : 'Lista Completa de Matrículas (Confirmadas e Pendentes)' }}
            </p>
        </div>

        {{-- Grelha com dados da turma, formador, sala, horário e lotação --}}
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Turma:</span>
                <span class="info-value">{{ $room->name }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Curso:</span>
                <span class="info-value">{{ $room->course->name ?? 'N/A' }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Formador:</span>
                <span class="info-value">{{ $room->teacher->name ?? 'Não atribuído' }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Sala:</span>
                <span class="info-value">
                    @if($room->classroom)
                        Sala {{ $room->classroom->number_of_classroom }}
                    @else
                        Não atribuída
                    @endif
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">Turno / Horário:</span>
                <span class="info-value">{{ $room->shift }} &bull; {{ \Carbon\Carbon::parse($room->start_time)->format('H:i') }} às {{ \Carbon\Carbon::parse($room->end_time)->format('H:i') }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Dias da Semana:</span>
                <span class="info-value">{{ is_array($room->days_of_week) ? implode(', ', $room->days_of_week) : $room->days_of_week }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Período:</span>
                <span class="info-value">
                    {{ $room->start_date ? $room->start_date->format('d/m/Y') : 'Data de início N/D' }}
                    a
                    {{ $room->end_date ? $room->end_date->format('d/m/Y') : 'Data de fim N/D' }}
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">Lotação Oficial:</span>
                <span class="info-value">{{ $totalConfirmed }} confirmado(s) / {{ $room->max_capacity }} vagas</span>
            </div>
        </div>

        {{-- Tabela nominal dos formandos com espaço para assinatura de presença --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="col-num text-center">Nº</th>
                        <th class="col-code">Nº Estudante</th>
                        <th>Nome Completo do Formando</th>
                        <th>Género</th>
                        <th class="col-bi">Bilhete de Identidade</th>
                        <th class="col-phone">Telefone</th>
                        @if ($currentFilter === 'todos')
                            <th>Estado</th>
                        @endif
                        <th class="col-signature">Assinatura / Presença</th>
                    </tr>
                </thead>
                <tbody>
                    @if($listRegistrations->count() > 0)
                        @foreach($listRegistrations as $index => $registration)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td>{{ $registration->student_number ?? 'Pendente' }}</td>
                                <td><strong>{{ $registration->enrollment->name ?? 'N/A' }}</strong></td>
                                <td>{{ $registration->enrollment->gender ?? '-' }}</td>
                                <td>{{ $registration->enrollment->number_of_identify ?? '-' }}</td>
                                <td>{{ $registration->enrollment->phone ?? '-' }}</td>
                                @if ($currentFilter === 'todos')
                                    <td>{{ $registration->status }}</td>
                                @endif
                                <td></td>
                            </tr>
                        @endforeach
                    @else
                        @for($i = 1; $i <= max(10, (int) $room->max_capacity); $i++)
                            <tr>
                                <td class="text-center">{{ $i }}</td>
                                <td class="blank-placeholder">&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                @if ($currentFilter === 'todos')
                                    <td>&nbsp;</td>
                                @endif
                                <td>&nbsp;</td>
                            </tr>
                        @endfor
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Secção de assinaturas do formador e coordenação pedagógica --}}
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">O Formador Responsável</div>
                <small class="signature-name">{{ $room->teacher->name ?? 'Assinatura' }}</small>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Coordenação Pedagógica / Direcção</div>
                <small class="signature-name">Carimbo e Assinatura</small>
            </div>
        </div>

        {{-- Rodapé com data/hora de emissão da pauta --}}
        <div class="doc-footer">
            <span>Emitido em: {{ date('d/m/Y \à\s H:i') }}</span>
            <span>Sistema Integrado de Gestão do Centro de Formação</span>
        </div>
    </div>
</body>
</html>
