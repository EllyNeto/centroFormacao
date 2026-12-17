{{-- Catálogo de Cursos do Site (site/course/list/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Cursos Disponíveis | Centro de Formação')

@section('content')
    <div class="page-title-wrapp">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-title-01">Cursos</h1>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <ul class="breadcrumbs">
                        <li class="active">
                            <a href="{{ route('site.home') }}">Início</a>
                        </li>
                        <li>Cursos</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="content-box padding-top-20 padding-bottom-63">
        <div class="container">
            {{-- Barra de Pesquisa de Cursos --}}
            <div class="row" style="margin-bottom: 30px;">
                <div class="col-md-8 col-md-offset-2">
                    <form action="{{ route('site.courses.index') }}" method="GET" class="row">
                        <div class="col-sm-9" style="margin-bottom: 10px;">
                            <input
                                type="text"
                                name="q"
                                class="site-form-control"
                                value="{{ $search }}"
                                placeholder="Pesquisar curso por nome ou descrição..."
                            >
                        </div>
                        <div class="col-sm-3">
                            <button type="submit" class="btn-01" style="width: 100%; height: 46px; padding: 0 18px;">
                                Pesquisar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @if ($courses->isNotEmpty())
                <div class="row">
                    @foreach ($courses as $index => $course)
                        @php
                            $imageNumber = str_pad((string) (($index % 8) + 1), 2, '0', STR_PAD_LEFT);
                            $openRoomsCount = (int) ($course->open_rooms_count ?? 0);
                        @endphp
                        <div class="col-xs-12 col-sm-6 col-md-3 col-lg-3" style="margin-bottom: 30px;">
                            <div class="product-list__item" style="width: 100%; float: none; margin: 0;">
                                <figure class="product-list__img">
                                    <a href="{{ route('site.courses.show', $course) }}">
                                        <img src="{{ asset("site/img/product_list/product_img-{$imageNumber}.jpg") }}" alt="{{ $course->name }}">
                                    </a>
                                </figure>
                                <div class="product-list__content">
                                    <a class="product-list__category" href="{{ route('site.courses.show', $course) }}">
                                        Curso Activo
                                    </a>
                                    <h3 class="product-list__title">
                                        <a href="{{ route('site.courses.show', $course) }}">{{ $course->name }}</a>
                                    </h3>
                                    <ul class="product-list__star-list">
                                        @for ($star = 0; $star < 5; $star++)
                                            <li>
                                                <a href="{{ route('site.courses.show', $course) }}">
                                                    <i class="fa fa-star" aria-hidden="true"></i>
                                                </a>
                                            </li>
                                        @endfor
                                    </ul>
                                    <p class="product-list__price">
                                        {{ number_format((float) $course->value, 0, ',', '.') }} Kz
                                    </p>
                                </div>
                                <div class="product-list__item-info">
                                    <p class="item-info__text-01">{{ $course->duration }} Horas</p>
                                    <p class="item-info__text-02">
                                        {{ $openRoomsCount }} {{ $openRoomsCount === 1 ? 'Turma' : 'Turmas' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($courses->hasPages())
                    <div class="row">
                        <div class="col-lg-12 text-center" style="margin-top: 20px;">
                            {{ $courses->links() }}
                        </div>
                    </div>
                @endif
            @else
                <div class="row">
                    <div class="col-lg-12">
                        <div class="site-empty-state">
                            <h4>Nenhum curso encontrado</h4>
                            <p>
                                @if ($search !== '')
                                    Não foram encontrados cursos activos correspondentes a "{{ $search }}".
                                @else
                                    De momento não existem cursos activos publicados.
                                @endif
                            </p>
                            <a href="{{ route('site.courses.index') }}" class="btn-01">Ver Todos os Cursos</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
