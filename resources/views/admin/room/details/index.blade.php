{{-- Vista: Detalhes da Turma, Lotação e Lista de Matrículas (admin/room/details/index.blade.php) --}}
@extends('layout.main')

@section('title', 'Detalhes da Turma')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    {{-- Cabeçalho da turma com botões de impressão, exportação CSV, edição e retorno --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0 text-dark">{{ $room->name }}</h4>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <a href="{{ route('room.printStudents', $room->id) }}" target="_blank" class="btn btn-outline-primary btn-sm" aria-label="Imprimir lista da turma">
                                <i class="fa fa-print me-1"></i> Lista da turma
                            </a>
                            <a href="{{ route('room.exportStudents', $room->id) }}" class="btn btn-outline-success btn-sm" aria-label="Exportar CSV">
                                <i class="fa fa-file-csv me-1"></i> CSV
                            </a>
                            @if (Auth::user()?->canEdit())
                                <a href="{{ route('room.edit', $room->id) }}" class="btn btn-primary btn-sm" aria-label="Editar">
                                    <i class="fa fa-pencil me-1"></i><span class="d-none d-sm-inline"> Editar</span>
                                </a>
                            @endif
                            <a href="{{ route('room.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="Voltar">
                                <i class="fa fa-arrow-left me-1"></i><span class="d-none d-sm-inline"> Voltar</span>
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- Pré-cálculo das colecções de matrículas confirmadas/pendentes e taxa de ocupação --}}
                        @php
                            $registrations = $room->relationLoaded('registrations') ? $room->registrations : collect();
                            $confirmedRegistrations = $registrations->filter(fn ($r) => $r->isConfirmed());
                            $pendingRegistrations = $registrations->filter(fn ($r) => $r->isPending());
                            $occupied = $room->occupiedSeats();
                            $capacity = $room->max_capacity;
                            $available = $room->availableSeats();
                            $percentage = $room->occupancyPercentage();
                        @endphp

                        {{-- Barra Superior de Lotação e Estado --}}
                        <div class="p-3 mb-4 rounded border bg-light">
                            <div class="row align-items-center">
                                <div class="col-md-4 mb-3 mb-md-0">
                                    <small class="text-muted text-uppercase font-w600 d-block fs-7 mb-1">Estado da Turma</small>
                                    @php
                                        $roomStatusBadge = match ($room->status) {
                                            'Aberta' => 'badge-success',
                                            'Em curso' => 'badge-warning',
                                            'Concluída' => 'badge-primary',
                                            default => 'badge-danger',
                                        };
                                    @endphp
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        <span class="badge light {{ $roomStatusBadge }} fs-6 px-3 py-2">{{ $room->status }}</span>
                                        <span class="badge light badge-success">{{ $confirmedRegistrations->count() }} confirmado(s)</span>
                                        @if ($pendingRegistrations->count() > 0)
                                            <span class="badge light badge-danger">{{ $pendingRegistrations->count() }} desactivado(s)</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="font-w600 text-dark">Ocupação: {{ $occupied }} de {{ $capacity }} lugares ocupados</span>
                                        <span class="font-w600 text-dark">
                                            {{ $available }} {{ $available == 1 ? 'vaga livre' : 'vagas livres' }} ({{ $percentage }}%)
                                        </span>
                                    </div>
                                    <div class="progress room-progress-track">
                                        <div class="progress-bar bg-primary room-progress-fill"
                                             role="progressbar"
                                             data-progress="{{ $percentage }}"
                                             aria-valuenow="{{ $percentage }}"
                                             aria-valuemin="0"
                                             aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            {{-- 1. Horários e Calendário --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 text-dark border-bottom pb-2">
                                        <i class="fa fa-clock text-muted me-2"></i>Horários e Calendário
                                    </h5>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Turno</small>
                                            <span class="fs-6 font-w600 text-dark">{{ $room->shift }}</span>
                                        </div>
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Horário das Aulas</small>
                                            <span class="fs-6 font-w600 text-dark">{{ \Carbon\Carbon::parse($room->start_time)->format('H:i') }} às {{ \Carbon\Carbon::parse($room->end_time)->format('H:i') }}</span>
                                        </div>
                                        <div class="col-12">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Dias da Semana</small>
                                            <span class="fs-6 font-w600 text-dark">{{ is_array($room->days_of_week) ? implode(', ', $room->days_of_week) : $room->days_of_week }}</span>
                                        </div>
                                        <div class="col-12">
                                            <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Período Previsto</small>
                                            <span class="fs-6 font-w600 text-dark">
                                                {{ $room->start_date ? $room->start_date->format('d/m/Y') : 'Início N/D' }}
                                                até
                                                {{ $room->end_date ? $room->end_date->format('d/m/Y') : 'Fim N/D' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- 2. Sala Física Atribuída --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 text-dark border-bottom pb-2">
                                        <i class="fa fa-door-open text-muted me-2"></i>Sala
                                    </h5>
                                    @if($room->classroom)
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Número da Sala</small>
                                                <span class="fs-6 font-w600 text-dark">Sala {{ $room->classroom->number_of_classroom }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Capacidade da Sala</small>
                                                <span class="fs-6 font-w600 text-dark">{{ $room->classroom->capacity }} lugares</span>
                                            </div>
                                            <div class="col-12">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Descrição / Equipamento</small>
                                                <span class="fs-6 text-dark">{{ $room->classroom->description ?? 'Sem observações adicionais.' }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Nenhuma sala física atribuída.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- 3. Curso Associado --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 text-dark border-bottom pb-2">
                                        <i class="fa fa-book-open text-muted me-2"></i>Curso Associado
                                    </h5>
                                    @if($room->course)
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Nome do Curso</small>
                                                <span class="fs-6 font-w600 text-dark">{{ $room->course->name }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Carga Horária</small>
                                                <span class="fs-6 font-w600 text-dark">{{ $room->course->formattedDuration() }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Valor da Propina</small>
                                                <span class="fs-6 font-w600 text-dark">{{ number_format((float) $room->course->value, 2, ',', '.') }} Kz</span>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Curso não identificado.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- 4. Formador Responsável --}}
                            <div class="col-md-6">
                                <div class="p-4 border rounded bg-white h-100 shadow-sm">
                                    <h5 class="font-w600 mb-3 text-dark border-bottom pb-2">
                                        <i class="fa fa-chalkboard-user text-muted me-2"></i>Formador
                                    </h5>
                                    @if($room->teacher)
                                        <div class="d-flex align-items-center mb-3">
                                            {{-- Fotografia do formador da turma servida a partir de `public/storage/{image}`; sem foto, exibe um marcador com ícone --}}
                                            @if($room->teacher->image)
                                                <img src="{{ asset('storage/' . $room->teacher->image) }}" class="rounded-circle me-3 room-avatar-detail" alt="{{ $room->teacher->name }}">
                                            @else
                                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center me-3 room-avatar-placeholder">
                                                    <i class="fa fa-user text-muted"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <span class="fs-6 font-w600 text-dark d-block">{{ $room->teacher->name }}</span>
                                                <small class="text-muted">{{ implode(', ', $room->teacher->specializations()) }}</small>
                                            </div>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Email</small>
                                                <span class="fs-6 font-w500 text-dark">{{ $room->teacher->email }}</span>
                                            </div>
                                            <div class="col-sm-6">
                                                <small class="text-muted d-block text-uppercase font-w600 fs-7 mb-1">Telefone</small>
                                                <span class="fs-6 font-w500 text-dark">{{ $room->teacher->phone }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Nenhum formador atribuído a esta turma.</p>
                                    @endif
                                </div>
                            </div>

                            {{-- 5. Lista de Formandos / Matrículas na Turma --}}
                            <div class="col-12">
                                <div class="p-4 border rounded bg-white shadow-sm">
                                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2 flex-wrap gap-2">
                                        <h5 class="font-w600 mb-0 text-dark">
                                            <i class="fa fa-users text-muted me-2"></i>Lista da Turma ({{ $registrations->count() }} total &bull; {{ $confirmedRegistrations->count() }} confirmado(s))
                                        </h5>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('room.printStudents', ['id' => $room->id, 'filter' => 'todos']) }}" target="_blank" class="btn btn-outline-secondary btn-xs">
                                                <i class="fa fa-print me-1"></i> Imprimir Todos
                                            </a>
                                            @if (Auth::user()?->canEdit())
                                                <a href="{{ route('registration.create') }}" class="btn btn-primary btn-xs">
                                                    Nova Matrícula
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                    @if($registrations->count() > 0)
                                        <div class="table-responsive">
                                            <table class="table table-hover style-1 custom-table cf-mobile-cards mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Nº Estudante</th>
                                                        <th>Nome</th>
                                                        <th>BI / Identificação</th>
                                                        <th>Ano Lectivo</th>
                                                        <th>Pagamento</th>
                                                        <th>Estado Matrícula</th>
                                                        <th class="text-end">Acções</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($registrations as $registration)
                                                        <tr>
                                                            <td data-label="Nº Estudante">
                                                                <div class="cf-cell-content">
                                                                    @if ($registration->student_number)
                                                                        <span class="badge light badge-success font-w600">
                                                                            {{ $registration->student_number }}
                                                                        </span>
                                                                    @else
                                                                        <span class="badge light badge-secondary">Por atribuir</span>
                                                                    @endif
                                                                    <small class="d-block text-muted">{{ $registration->formattedCode() }}</small>
                                                                </div>
                                                            </td>
                                                            <td data-label="Nome">
                                                                <a href="{{ route('registration.show', $registration->id) }}" class="font-w600 text-dark">
                                                                    {{ $registration->enrollment->name ?? 'N/A' }}
                                                                </a>
                                                            </td>
                                                            <td data-label="BI">{{ $registration->enrollment->number_of_identify ?? '-' }}</td>
                                                            <td data-label="Ano Lectivo">{{ $registration->academic_year }}</td>
                                                            <td data-label="Pagamento">
                                                                <span class="badge light {{ $registration->enrollment?->paymentStatusBadgeClass() ?? 'badge-danger' }}">
                                                                    {{ $registration->enrollment?->paymentStatusLabel() ?? 'Por Pagar' }}
                                                                </span>
                                                            </td>
                                                            <td data-label="Estado">
                                                                <span class="badge light {{ $registration->statusBadgeClass() }}">
                                                                    {{ $registration->status }}
                                                                </span>
                                                            </td>
                                                            <td data-label="Acções" class="text-end">
                                                                <a href="{{ route('registration.show', $registration->id) }}" class="btn btn-outline-primary btn-xs">
                                                                    <i class="fa fa-eye me-1"></i> Ver
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Nenhuma matrícula alocada a esta turma até ao momento.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
