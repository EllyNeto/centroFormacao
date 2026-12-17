{{-- Página Sobre Nós (site/about/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Sobre Nós | Centro de Formação')
@section('main_class', 'about-us')

@section('content')
    <div class="page-title-wrapp">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-title-01">Sobre Nós</h1>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <ul class="breadcrumbs">
                        <li class="active">
                            <a href="{{ route('site.home') }}">Início</a>
                        </li>
                        <li>Sobre Nós</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="content-box-01 padding-top-33 padding-bottom-78">
        <div class="container">
            <div class="row">
                <div class="col-sm-6 col-md-6 col-lg-6">
                    <img src="{{ asset('site/img/about-slider/about-slider_01.jpg') }}" alt="Centro de Formação" class="img-responsive" style="width: 100%; border-radius: 4px;">
                </div>
                <div class="col-sm-6 col-md-6 col-lg-6">
                    <div class="servise-box-01">
                        <h2>
                            <span>Construímos</span> o Futuro Profissional
                        </h2>
                        <p>
                            O nosso Centro de Formação dedica-se à capacitação técnica e profissional de jovens e adultos,
                            oferecendo cursos práticos alinhados às exigências reais do mercado. Com o nosso portal digital,
                            reduzimos as filas na secretaria e tornamos o processo de pré-inscrição mais rápido, organizado e transparente.
                        </p>

                        <div class="module_skills">
                            <div class="module_inner">
                                <div class="shortcode_skills">
                                    <ul class="skills_list">
                                        <li class="skill_li skill_li-in">
                                            <h6 class="skill-title">Formação Prática</h6>
                                            <div class="diagram_bar">
                                                <div class="skill_div skill_div-style" data-percent="95%" style="width: 95%;"></div>
                                            </div>
                                            <p class="skill_percent skill_div" data-percent="95%">95%</p>
                                        </li>
                                        <li class="skill_li skill_li-in">
                                            <h6 class="skill-title">Acompanhamento Pedagógico</h6>
                                            <div class="diagram_bar">
                                                <div class="skill_div skill_div-style" data-percent="92%" style="width: 92%;"></div>
                                            </div>
                                            <p class="skill_percent skill_div" data-percent="92%">92%</p>
                                        </li>
                                        <li class="skill_li skill_li-in">
                                            <h6 class="skill-title">Satisfação dos Formandos</h6>
                                            <div class="diagram_bar">
                                                <div class="skill_div skill_div-style" data-percent="90%" style="width: 90%;"></div>
                                            </div>
                                            <p class="skill_percent skill_div" data-percent="90%">90%</p>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Indicadores do Centro --}}
    <div class="content-box-02 padding-top-80 padding-bottom-80">
        <div class="container">
            <div class="row text-center">
                <div class="col-xs-6 col-sm-3">
                    <h2 style="font-size: 42px; font-weight: 700; color: #1D4ED8;">{{ $stats['courses'] }}</h2>
                    <p style="font-weight: 600; color: #0F172A;">Cursos Activos</p>
                </div>
                <div class="col-xs-6 col-sm-3">
                    <h2 style="font-size: 42px; font-weight: 700; color: #1E40AF;">{{ $stats['teachers'] }}</h2>
                    <p style="font-weight: 600; color: #0F172A;">Formadores</p>
                </div>
                <div class="col-xs-6 col-sm-3">
                    <h2 style="font-size: 42px; font-weight: 700; color: #1D4ED8;">{{ $stats['rooms'] }}</h2>
                    <p style="font-weight: 600; color: #0F172A;">Turmas Abertas</p>
                </div>
                <div class="col-xs-6 col-sm-3">
                    <h2 style="font-size: 42px; font-weight: 700; color: #1E40AF;">{{ $stats['enrollments'] }}</h2>
                    <p style="font-weight: 600; color: #0F172A;">Inscrições Registadas</p>
                </div>
            </div>
        </div>
    </div>

    <div class="content-box-01 padding-top-80 padding-bottom-80">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <h3 class="title-02">Pronto para <span>Começar?</span></h3>
                    <p class="subtitle-01">Faça a sua pré-inscrição online em poucos minutos e evite deslocações desnecessárias ao centro.</p>
                    <a href="{{ route('site.enrollment.create') }}" class="btn-01">Fazer Pré-Inscrição Agora</a>
                </div>
            </div>
        </div>
    </div>
@endsection
