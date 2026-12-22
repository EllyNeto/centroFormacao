{{-- 
    Vista: Detalhes do Curso (admin/course/details/index.blade.php)
    Descrição: Exibe os dados gerais do curso (preço, carga horária, estado, data de registo e descrição)
               bem como a tabela das turmas activas alocadas a este curso com atalho para os seus detalhes.
--}}
@extends('layout.main')

@section('title', 'Detalhes do Curso')

@section('content')
@php
    $rooms = (class_exists(\App\Models\Room::class) && \Illuminate\Support\Facades\Schema::hasTable('rooms')) ? ($course->rooms ?? collect()) : collect();
@endphp

{{-- Estrutura principal da página --}}
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                {{-- Cartão de Detalhes do Curso --}}
                <div class="card">

                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h4 class="card-title mb-0">{{ $course->name }}</h4>
                        <div class="d-flex gap-2">
                            @if (Auth::user()?->canEdit())
                                <a href="{{ route('course.edit', $course->id) }}" class="btn btn-warning btn-sm text-white" aria-label="Editar curso">
                                    <i class="fa fa-edit me-1"></i><span class="d-none d-sm-inline"> Editar</span>
                                </a>
                            @endif
                            <a href="{{ route('course.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="Voltar">
                                <i class="fa fa-arrow-left me-1"></i><span class="d-none d-sm-inline"> Voltar</span>
                            </a>
                        </div>
                    </div>

                    {{-- Corpo com os cartões informativos do curso --}}
                    <div class="card-body p-4">
                        <div class="row mb-4">
                            {{-- Bloco 1: Estado --}}
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded {{ $course->status ? 'bg-light' : 'cf-card-disabled' }}">
                                    <h6 class="{{ $course->status ? 'text-primary' : 'text-danger' }} mb-1">
                                        <i class="fa {{ $course->status ? 'fa-toggle-on' : 'fa-toggle-off' }} me-1"></i> Estado
                                    </h6>
                                    <p class="fw-bold mb-0 fs-16">
                                        <span class="badge light {{ $course->status ? 'badge-success' : 'badge-danger' }}">
                                            {{ $course->status ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </p>
                                </div>
                            </div>

                            {{-- Bloco 2: Preço do Curso --}}
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1">
                                        <i class="fa fa-money-bill-wave me-1"></i> Preço do Curso
                                    </h6>
                                    <p class="fw-bold mb-0 fs-16">{{ number_format($course->value, 2, ',', '.') }} Kz</p>
                                </div>
                            </div>

                            {{-- Bloco 3: Carga Horária --}}
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1">
                                        <i class="fa fa-clock me-1"></i> Carga Horária
                                    </h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $course->formattedDuration() }}</p>
                                </div>
                            </div>

                            {{-- Bloco 4: Data de Registo --}}
                            <div class="col-md-3 mb-3">
                                <div class="p-3 border rounded bg-light">
                                    <h6 class="text-primary mb-1">
                                        <i class="fa fa-calendar me-1"></i> Registado em
                                    </h6>
                                    <p class="fw-bold mb-0 fs-16">{{ $course->created_at ? $course->created_at->format('d/m/Y') : 'N/A' }}</p>
                                </div>
                            </div>

                            {{-- Bloco 5: Imagem Ilustrativa --}}
                            <div class="col-md-4 mb-3">
                                <div class="p-3 border rounded bg-light h-100">
                                    <h6 class="text-primary mb-2">
                                        <i class="fa fa-image me-1"></i> Imagem de Ilustração
                                    </h6>
                                    <img src="{{ $course->coverImageUrl() }}"
                                         alt="{{ $course->name }}"
                                         class="img-fluid rounded border w-100 object-fit-cover"
                                         style="max-height: 180px;">
                                </div>
                            </div>

                            {{-- Bloco 6: Observação e Área Formativa --}}
                            <div class="col-md-8 mb-3">
                                <div class="p-3 border rounded bg-light h-100">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                        <h6 class="text-primary mb-0">
                                            <i class="fa fa-info-circle me-1"></i> Observação
                                        </h6>
                                        <span class="badge light badge-primary">
                                            <i class="fa fa-layer-group me-1"></i> {{ $course->areaLabel() }}
                                        </span>
                                    </div>
                                    <p class="mb-0 cf-pre-line">{{ $course->description ?: 'Nenhuma descrição registada para este curso.' }}</p>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- Secção: Turmas Atribuídas a este Curso --}}
                        <h5 class="text-primary mb-3">
                            <i class="fa fa-list me-2"></i> Turmas Atribuídas a Este Curso
                        </h5>

                        <div class="table-responsive">
                            <table class="table table-hover style-1 custom-table cf-mobile-cards">
                                <thead>
                                    <tr>
                                        <th>Nome da Turma</th>
                                        <th>Formador</th>
                                        <th>Sala</th>
                                        <th>Turno</th>
                                        <th>Horário de Aulas</th>
                                        <th>Capacidade da Turma</th>
                                        <th class="text-end">Acções</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {{-- Iteração sobre as turmas associadas ao curso --}}
                                    @forelse ($rooms as $room)
                                        <tr>
                                            <td data-label="Turma"><strong>{{ $room->name }}</strong></td>
                                            <td data-label="Formador">{{ $room->teacher->name ?? 'N/A' }}</td>
                                            <td data-label="Sala">
                                                @if ($room->classroom)
                                                    <span class="badge light badge-primary">Sala {{ $room->classroom->number_of_classroom }}</span>
                                                @else
                                                    <span class="text-muted">Sem sala</span>
                                                @endif
                                            </td>
                                            <td data-label="Turno"><span class="badge light badge-info">{{ $room->shift }}</span></td>
                                            <td data-label="Horário">
                                                <i class="fa fa-clock me-1 text-muted"></i>
                                                {{ \Carbon\Carbon::parse($room->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($room->end_time)->format('H:i') }}
                                            </td>
                                            <td data-label="Capacidade">{{ $room->max_capacity }} lugares</td>
                                            <td data-label="Acções" class="text-end">
                                                <a href="{{ \Illuminate\Support\Facades\Route::has('room.show') ? route('room.show', $room->id) : '#' }}" class="btn btn-xs btn-outline-primary">
                                                    <i class="fa fa-eye me-1"></i> Ver Turma
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        {{-- Estado quando não existem turmas atribuídas a este curso --}}
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">
                                                <i class="fa fa-info-circle me-1"></i> Nenhuma turma atribuída a este curso no momento.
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

