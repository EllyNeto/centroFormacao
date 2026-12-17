{{-- Página de Detalhes do Curso (site/course/details/index.blade.php) --}}
@extends('site.layout.main')

@section('title', $course->name.' | Centro de Formação')

@section('content')
    <div class="page-title-wrapp">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-title-01">{{ $course->name }}</h1>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <ul class="breadcrumbs">
                        <li class="active">
                            <a href="{{ route('site.home') }}">Início</a>
                        </li>
                        <li class="active">
                            <a href="{{ route('site.courses.index') }}">Cursos</a>
                        </li>
                        <li>{{ $course->name }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="content-box-01 single-course padding-top-33 padding-bottom-63">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <figure class="single-course-img">
                        <img src="{{ asset('site/img/course/course_01.jpg') }}" alt="{{ $course->name }}">
                    </figure>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <ul class="single-course__star-list">
                        @for ($star = 0; $star < 5; $star++)
                            <li>
                                <a href="#detalhes-curso">
                                    <i class="fa fa-star" aria-hidden="true"></i>
                                </a>
                            </li>
                        @endfor
                    </ul>
                    <ul class="single-course__info-list">
                        <li>
                            <p class="category">Formação Presencial</p>
                        </li>
                        <li>
                            <p class="lessons">{{ $course->duration }} Horas</p>
                        </li>
                        <li>
                            <p class="seats">{{ $openRooms->count() }} {{ $openRooms->count() === 1 ? 'Turma Aberta' : 'Turmas Abertas' }}</p>
                        </li>
                    </ul>
                    <div class="single-course__wrapp" id="detalhes-curso">
                        <h2 class="single-course__title">{{ $course->name }}</h2>
                        <p class="single-course__price-info">{{ number_format((float) $course->value, 2, ',', '.') }} Kz</p>
                    </div>

                    <div style="margin-bottom: 30px;">
                        <a href="{{ route('site.enrollment.create', ['course_id' => $course->id]) }}" class="btn-01">
                            Fazer Pré-Inscrição Neste Curso
                        </a>
                    </div>

                    <div class="tabs single-course-tabs">
                        <ul class="tabs__caption">
                            <li class="active">Descrição</li>
                            <li>Turmas e Horários</li>
                            <li>Formadores</li>
                        </ul>

                        {{-- Aba 1: Descrição do Curso --}}
                        <div class="tabs__content active">
                            <p>{{ $course->description ?: 'Curso de formação profissional com foco prático e acompanhamento contínuo.' }}</p>
                            <p>
                                <strong>Carga Horária Total:</strong> {{ $course->duration }} horas.<br>
                                <strong>Propina do Curso:</strong> {{ number_format((float) $course->value, 2, ',', '.') }} Kz.<br>
                                <strong>Turnos Disponíveis:</strong> Manhã, Tarde e Noite (sujeito à disponibilidade das turmas).
                            </p>
                        </div>

                        {{-- Aba 2: Turmas Abertas --}}
                        <div class="tabs__content">
                            @if ($openRooms->isNotEmpty())
                                <div class="table-responsive">
                                    <table class="site-rooms-table">
                                        <thead>
                                            <tr>
                                                <th>Turma</th>
                                                <th>Turno</th>
                                                <th>Horário</th>
                                                <th>Dias</th>
                                                <th>Vagas Disponíveis</th>
                                                <th>Acção</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($openRooms as $room)
                                                <tr>
                                                    <td><strong>{{ $room->name }}</strong></td>
                                                    <td>{{ $room->shift }}</td>
                                                    <td>
                                                        @if ($room->start_time && $room->end_time)
                                                            {{ substr((string) $room->start_time, 0, 5) }} - {{ substr((string) $room->end_time, 0, 5) }}
                                                        @else
                                                            A definir
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ is_array($room->days_of_week) && count($room->days_of_week) > 0 ? implode(', ', $room->days_of_week) : 'A definir' }}
                                                    </td>
                                                    <td>{{ $room->availableSeats() }} / {{ $room->max_capacity }}</td>
                                                    <td>
                                                        <a href="{{ route('site.enrollment.create', ['course_id' => $course->id, 'shift' => $room->shift]) }}" class="site-course-meta-badge">
                                                            Pré-Inscrever
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p>Ainda não existem turmas abertas publicadas para este curso. Pode submeter a sua pré-inscrição online para reservar prioridade na abertura da próxima turma.</p>
                            @endif
                        </div>

                        {{-- Aba 3: Formadores --}}
                        <div class="tabs__content">
                            @if ($teachers->isNotEmpty())
                                @foreach ($teachers as $teacher)
                                    <div class="teachers-wrapp" style="margin-bottom: 24px;">
                                        <div class="row">
                                            <div class="col-sm-3 col-md-3 col-lg-3">
                                                <figure class="teachers__img">
                                                    <img
                                                        src="{{ $teacher->image ? asset('storage/'.$teacher->image) : asset('site/img/course/course_02.jpg') }}"
                                                        alt="{{ $teacher->name }}"
                                                    >
                                                </figure>
                                            </div>
                                            <div class="col-sm-9 col-md-9 col-lg-9">
                                                <h4 class="teachers__title">{{ $teacher->name }}</h4>
                                                <p class="teachers__subtitle">{{ $teacher->specialization ?: 'Formador Especialista' }}</p>
                                                <p class="teachers__text">
                                                    Formador afecto às turmas do curso {{ $course->name }}, com acompanhamento técnico e avaliação prática dos formandos.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <p>Os formadores responsáveis serão apresentados assim que a turma for constituída.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
