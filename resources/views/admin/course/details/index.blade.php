{{-- 
    Vista: Detalhes do Curso (admin/course/details/index.blade.php)
    Descrição: Apresenta as informações completas do curso (preço, carga horária em horas, estado, descrição)
               e a listagem de todas as turmas activas alocadas a este curso.
--}}
@extends('layout.main')

@section('title', 'Detalhes do Curso')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                        <div>
                            <h4 class="card-title mb-1 text-primary fw-bold">
                                <i class="fa fa-book me-2"></i>Detalhes do Curso: {{ $course->name }}
                            </h4>
                            <p class="subtitle text-muted mb-0 small">Dados do curso e turmas associadas.</p>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('course.edit', $course->id) }}" class="btn btn-warning btn-sm text-white d-inline-flex align-items-center">
                                <i class="fa fa-edit me-1"></i> Editar Curso
                            </a>
                            <a href="{{ route('course.index') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center">
                                <i class="fa fa-arrow-left me-1"></i> Voltar à Listagem
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-3 mb-4">
                            <div class="col-xl-3 col-lg-6 col-sm-6">
                                <div class="p-3 border rounded bg-light d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small d-block mb-1">Estado</span>
                                        @if($course->status)
                                            <span class="badge light badge-success font-w700 fs-14 px-3 py-1">
                                                <i class="fa fa-check-circle me-1"></i> Activo
                                            </span>
                                        @else
                                            <span class="badge light badge-danger font-w700 fs-14 px-3 py-1">
                                                <i class="fa fa-times-circle me-1"></i> Inactivo
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-primary fs-28">
                                        <i class="fa fa-toggle-on"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-3 col-lg-6 col-sm-6">
                                <div class="p-3 border rounded bg-light d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small d-block mb-1">Preço do Curso</span>
                                        <h5 class="fw-bold text-dark mb-0 fs-18">
                                            {{ number_format($course->value, 2, ',', '.') }} Kz
                                        </h5>
                                    </div>
                                    <div class="text-primary fs-28">
                                        <i class="fa fa-money"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-3 col-lg-6 col-sm-6">
                                <div class="p-3 border rounded bg-light d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small d-block mb-1">Carga Horária</span>
                                        <h5 class="fw-bold text-dark mb-0 fs-18">
                                            {{ $course->duration }} {{ $course->duration == 1 ? 'hora' : 'horas' }}
                                        </h5>
                                    </div>
                                    <div class="text-primary fs-28">
                                        <i class="fa fa-clock-o"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-3 col-lg-6 col-sm-6">
                                <div class="p-3 border rounded bg-light d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small d-block mb-1">Registado em</span>
                                        <h5 class="fw-bold text-dark mb-0 fs-18">
                                            {{ $course->created_at ? $course->created_at->format('d/m/Y') : 'N/A' }}
                                        </h5>
                                    </div>
                                    <div class="text-primary fs-28">
                                        <i class="fa fa-calendar"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h5 class="text-primary font-w600 mb-2">
                                <i class="fa fa-file-text-o me-2"></i>Descrição e Objectivos
                            </h5>
                            <div class="p-3 bg-light rounded border">
                                <p class="fs-15 text-dark mb-0" style="line-height: 1.8; white-space: pre-line;">{{ $course->description ?: 'Nenhuma descrição registada para este curso.' }}</p>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <h5 class="text-primary font-w600 mb-0">
                                <i class="fa fa-users me-2"></i>Turmas Deste Curso
                            </h5>
                        </div>

                        @php
                            $rooms = (class_exists(\App\Models\Room::class) && \Illuminate\Support\Facades\Schema::hasTable('rooms')) ? ($course->rooms ?? []) : [];
                        @endphp

                        <div class="table-responsive">
                            <table class="table table-hover style-1 custom-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Turma</th>
                                        <th>Formador</th>
                                        <th>Sala</th>
                                        <th>Turno</th>
                                        <th>Horário</th>
                                        <th>Capacidade</th>
                                        <th class="text-end">Acções</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rooms as $room)
                                        <tr>
                                            <td><strong>{{ $room->name }}</strong></td>
                                            <td>{{ $room->teacher->name ?? 'N/A' }}</td>
                                            <td>
                                                @if($room->classroom)
                                                    <span class="badge light badge-success">Sala {{ $room->classroom->number_of_classroom }}</span>
                                                @else
                                                    <span class="text-muted">Sem sala</span>
                                                @endif
                                            </td>
                                            <td><span class="badge light badge-info">{{ $room->shift }}</span></td>
                                            <td>
                                                <i class="fa fa-clock-o me-1 text-muted"></i>
                                                {{ \Carbon\Carbon::parse($room->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($room->end_time)->format('H:i') }}
                                            </td>
                                            <td>{{ $room->max_capacity }} lugares</td>
                                            <td class="text-end">
                                                <a href="{{ \Illuminate\Support\Facades\Route::has('room.show') ? route('room.show', $room->id) : '#' }}" class="btn btn-xs btn-outline-primary">
                                                    <i class="fa fa-eye me-1"></i> Ver Turma
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">
                                                <i class="fa fa-info-circle me-1"></i> Nenhuma turma registada para este curso até ao momento.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

