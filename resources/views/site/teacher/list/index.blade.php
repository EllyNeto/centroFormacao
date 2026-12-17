{{-- Página da Equipa de Formadores (site/teacher/list/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Equipa de Formadores | Centro de Formação')

@section('content')
    <div class="page-title-wrapp">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-title-01">Formadores</h1>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <ul class="breadcrumbs">
                        <li class="active">
                            <a href="{{ route('site.home') }}">Início</a>
                        </li>
                        <li>Formadores</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="padding-top-33 padding-bottom-63">
        <div class="container">
            @if ($teachers->isNotEmpty())
                <div class="row">
                    @foreach ($teachers as $index => $teacher)
                        @php
                            $fallbackNumber = str_pad((string) (($index % 6) + 1), 2, '0', STR_PAD_LEFT);
                            $photoUrl = $teacher->image
                                ? asset('storage/'.$teacher->image)
                                : asset("site/img/team/team_{$fallbackNumber}.jpg");
                        @endphp
                        <div class="col-xs-12 col-sm-6 col-md-4 col-lg-4" style="margin-bottom: 30px;">
                            <div class="team-block">
                                <figure class="team-img">
                                    <img src="{{ $photoUrl }}" alt="{{ $teacher->name }}" style="width: 100%; height: 290px; object-fit: cover;">
                                </figure>
                                <h3 class="team-title">{{ $teacher->name }}</h3>
                                <p class="team-subtitle">{{ $teacher->specialization ?: 'Formador Profissional' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="site-empty-state">
                    <h4>Corpo docente em actualização</h4>
                    <p>Em breve apresentaremos todos os nossos formadores nesta página.</p>
                    <a href="{{ route('site.courses.index') }}" class="btn-01">Explorar Cursos</a>
                </div>
            @endif
        </div>
    </div>
@endsection
