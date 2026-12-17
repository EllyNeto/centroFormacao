{{-- Página Inicial do Site do Centro de Formação (site/home/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Centro de Formação | Início')
@section('body_class', 'home-01')

@section('hero')
    <div class="row">
        <div class="col-lg-12">
            <form class="search-bg" action="{{ route('site.courses.index') }}" method="GET">
                <label class="search-bg__title" for="hero-search-course">
                    Escolha Entre os Nossos <span>Cursos de Formação</span>
                </label>
                <input
                    id="hero-search-course"
                    class="search-bg__text"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Que curso pretende frequentar? Pesquise aqui..."
                >
                <button class="search-bg__btn" type="submit">Pesquisar</button>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12 text-center">
            <div class="owl-carousel owl-option-02">
                @php
                    $areas = [
                        ['icon' => 'hov-img-01', 'title' => 'Gestão e Finanças'],
                        ['icon' => 'hov-img-02', 'title' => 'Línguas'],
                        ['icon' => 'hov-img-03', 'title' => 'Design e Multimédia'],
                        ['icon' => 'hov-img-04', 'title' => 'Tecnologia e Redes'],
                        ['icon' => 'hov-img-05', 'title' => 'Administração'],
                        ['icon' => 'hov-img-01', 'title' => 'Contabilidade'],
                        ['icon' => 'hov-img-02', 'title' => 'Informática'],
                        ['icon' => 'hov-img-03', 'title' => 'Programação'],
                        ['icon' => 'hov-img-04', 'title' => 'Empreendedorismo'],
                        ['icon' => 'hov-img-05', 'title' => 'Certificação'],
                    ];
                @endphp
                @foreach ($areas as $area)
                    <div class="item">
                        <a href="{{ route('site.courses.index') }}" class="owl-option-02__box-01">
                            <div class="owl-option-02__img-wrapp {{ $area['icon'] }}"></div>
                            <h3 class="owl-option-02__title">{{ $area['title'] }}</h3>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@section('content')
    {{-- Secção de Boas-Vindas --}}
    <div class="content-box-02">
        <div class="table-01">
            <div class="table-01__row">
                <div class="table-01__box-01">
                    <div class="table-01__content">
                        <h3 class="title-01">
                            <span>Bem-vindo</span> ao Centro de Formação
                        </h3>
                        <div class="content-box-01__text">
                            <p>
                                Formamos profissionais preparados para os desafios actuais do mercado de trabalho.
                                Agora pode consultar os nossos cursos, horários disponíveis e efectuar a sua
                                pré-inscrição online sem precisar de enfrentar filas presenciais.
                            </p>
                        </div>
                        <p class="author-info">
                            - Direcção Académica,
                            <span>Centro de Formação</span>
                        </p>
                        <div class="author-img">
                            <img src="{{ asset('site/img/author_img.png') }}" alt="Assinatura institucional">
                        </div>
                    </div>
                </div>
                <div class="table-01__box-02">
                    <img class="table-01__img" src="{{ asset('site/img/img_01.jpg') }}" alt="Instalações do Centro de Formação">
                </div>
            </div>
        </div>
    </div>

    {{-- Secção de Diferenciais --}}
    <div class="content-box-01 padding-top-100 padding-sm-top-50">
        <div class="container">
            <div class="row">
                <div class="col-sm-4 col-md-4 col-lg-4">
                    <div class="servises-item serv-item-01">
                        <h3 class="servises-item__title">Pré-Inscrição Online</h3>
                        <div class="servises-item__text">
                            <p>Registe a sua candidatura a partir de casa ou do telemóvel e receba o código de confirmação directamente no seu email.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4 col-md-4 col-lg-4">
                    <div class="servises-item serv-item-02">
                        <h3 class="servises-item__title">Certificação Reconhecida</h3>
                        <div class="servises-item__text">
                            <p>Todos os cursos incluem certificação final emitida após conclusão com aproveitamento e validação académica.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4 col-md-4 col-lg-4">
                    <div class="servises-item serv-item-03">
                        <h3 class="servises-item__title">Aulas Práticas</h3>
                        <div class="servises-item__text">
                            <p>Metodologia orientada para projectos reais em salas equipadas, promovendo aprendizagem aplicada desde o primeiro dia.</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-4 col-md-4 col-lg-4">
                    <div class="servises-item serv-item-04">
                        <h3 class="servises-item__title">Turnos Flexíveis</h3>
                        <div class="servises-item__text">
                            <p>Disponibilizamos turmas nos turnos da manhã, tarde e noite para se adequar à sua rotina profissional ou académica.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4 col-md-4 col-lg-4">
                    <div class="servises-item serv-item-05">
                        <h3 class="servises-item__title">Formadores Qualificados</h3>
                        <div class="servises-item__text">
                            <p>Corpo docente com experiência prática no mercado e acompanhamento contínuo ao longo de toda a formação.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4 col-md-4 col-lg-4">
                    <div class="servises-item serv-item-06">
                        <h3 class="servises-item__title">Acompanhamento Transparente</h3>
                        <div class="servises-item__text">
                            <p>Receba notificações por email em cada etapa: pré-inscrição, confirmação de pagamento e atribuição de turma.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Secção Parallax CTA --}}
    <div class="parallax parallax_01" data-type="background" data-speed="10">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="parallax-content-01">
                        <h3 class="parallax-title">
                            Mais de <span>{{ number_format(max($stats['enrollments'], 1), 0, ',', '.') }}+</span> Candidaturas Registadas
                        </h3>
                        <div class="parallax-text">
                            <p>
                                Evite deslocações desnecessárias e filas na secretaria. Escolha o seu curso, preencha os seus dados
                                online e garanta o seu lugar na próxima turma.
                            </p>
                        </div>
                        <a href="{{ route('site.enrollment.create') }}" class="parallax-btn">Fazer Pré-Inscrição</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Secção de Cursos em Destaque --}}
    <div class="content-box-01 padding-top-93">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <h3 class="title-02 title-02--mr-01">
                        Nossos Cursos <span>Disponíveis</span>
                    </h3>
                    <p class="subtitle-01">
                        Explore a nossa oferta formativa actualizada directamente a partir da secretaria do Centro de Formação.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="content-box-01 padding-bottom-100">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    @if ($courses->isNotEmpty())
                        <ul class="product-list">
                            @foreach ($courses as $index => $course)
                                @php
                                    $imageNumber = str_pad((string) (($index % 8) + 1), 2, '0', STR_PAD_LEFT);
                                    $openRoomsCount = (int) ($course->open_rooms_count ?? 0);
                                @endphp
                                <li class="product-list__item">
                                    <figure class="product-list__img">
                                        <a href="{{ route('site.courses.show', $course) }}">
                                            <img src="{{ asset("site/img/product_list/product_img-{$imageNumber}.jpg") }}" alt="{{ $course->name }}">
                                        </a>
                                    </figure>
                                    <div class="product-list__content">
                                        <a class="product-list__category" href="{{ route('site.courses.show', $course) }}">
                                            Formação Profissional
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
                                            {{ $openRoomsCount }} {{ $openRoomsCount === 1 ? 'Turma Aberta' : 'Turmas Abertas' }}
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="site-empty-state">
                            <h4>Catálogo de cursos em actualização</h4>
                            <p>Neste momento estamos a preparar novas turmas. Entre em contacto connosco ou faça já o seu pedido de informação.</p>
                            <a href="{{ route('site.contact.index') }}" class="btn-01">Contactar Secretaria</a>
                        </div>
                    @endif
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12 text-center">
                    <a href="{{ route('site.courses.index') }}" class="btn-01">Ver Todos os Cursos</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Secção Acordeão: O que nos distingue --}}
    <div class="content-box-02 content-box-02--ak">
        <div class="table-02">
            <div class="table-02__row">
                <div class="table-02__box-01">
                    <img class="table-02__img" src="{{ asset('site/img/img_02.jpg') }}" alt="Ambiente académico do centro">
                </div>
                <div class="table-02__box-02">
                    <div class="accordion-wrapp">
                        <h3 class="title-03">
                            Como Funciona a <span>Inscrição?</span>
                        </h3>
                        <div class="accordion-01">
                            <h6 data-count="1" class="accordion-01__title expanded_yes">1. Escolha o Curso e o Turno</h6>
                            <div class="accordion-01__body">
                                <div class="accordion-01__text">
                                    <p>Consulte a lista de cursos disponíveis, verifique a carga horária, o valor da propina e as turmas abertas antes de se candidatar.</p>
                                </div>
                            </div>
                            <h6 data-count="2" class="accordion-01__title expanded_no">2. Preencha a Pré-Inscrição Online</h6>
                            <div class="accordion-01__body">
                                <div class="accordion-01__text">
                                    <p>Submeta os seus dados pessoais (Nome, BI, Email e Telefone) através do formulário do site sem precisar de se deslocar ao centro.</p>
                                </div>
                            </div>
                            <h6 data-count="3" class="accordion-01__title expanded_no">3. Receba o Código por Email
                                <span class="ico"></span>
                            </h6>
                            <div class="accordion-01__body">
                                <div class="accordion-01__text">
                                    <p>Assim que a pré-inscrição é submetida, recebe automaticamente um email com o código oficial da inscrição e as instruções seguintes.</p>
                                </div>
                            </div>
                            <h6 data-count="4" class="accordion-01__title expanded_no">4. Confirmação de Pagamento e Matrícula
                                <span class="ico"></span>
                            </h6>
                            <div class="accordion-01__body">
                                <div class="accordion-01__text">
                                    <p>Após validação do pagamento pela tesouraria, a sua matrícula é confirmada e recebe por email o número de estudante e os dados da turma.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Secção Próximas Turmas e Destaques --}}
    <div class="content-box-01 padding-top-93 padding-bottom-63">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <h3 class="title-05">
                        Avisos &amp; <span>Turmas Abertas</span>
                    </h3>
                    <p class="subtitle-01">
                        Acompanhe as turmas actualmente com inscrições abertas e planeie a sua formação com antecedência.
                    </p>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-6 col-md-6 col-lg-6">
                    <ul class="news-block">
                        <li class="news-item">
                            <figure class="news-item__img">
                                <a href="{{ route('site.enrollment.create') }}">
                                    <img src="{{ asset('site/img/news_img/news_img_01.jpg') }}" alt="Pré-inscrição online">
                                </a>
                            </figure>
                            <div class="news-item__content">
                                <p class="news-item__date">{{ now()->format('d/m/Y') }}</p>
                                <h3 class="news-item__title">
                                    <a href="{{ route('site.enrollment.create') }}">Pré-Inscrições Online Abertas para Novos Formandos</a>
                                </h3>
                                <a href="{{ route('site.enrollment.create') }}" class="news-item__btn">Inscrever-me</a>
                            </div>
                        </li>
                        <li class="news-item">
                            <figure class="news-item__img">
                                <a href="{{ route('site.courses.index') }}">
                                    <img src="{{ asset('site/img/news_img/news_img_02.jpg') }}" alt="Catálogo de cursos">
                                </a>
                            </figure>
                            <div class="news-item__content">
                                <p class="news-item__date">{{ now()->format('d/m/Y') }}</p>
                                <h3 class="news-item__title">
                                    <a href="{{ route('site.courses.index') }}">Consulte os Cursos Activos e Turnos Disponíveis</a>
                                </h3>
                                <a href="{{ route('site.courses.index') }}" class="news-item__btn">Ver Cursos</a>
                            </div>
                        </li>
                    </ul>
                </div>
                <div class="col-sm-6 col-md-6 col-lg-6">
                    <div class="news-info">
                        @forelse ($openRooms as $room)
                            <div class="news-info__post">
                                <div class="news-info__date-block">
                                    <p>{{ $room->start_date ? $room->start_date->format('d') : '--' }}</p>
                                    <span>{{ $room->start_date ? $room->start_date->format('M') : $room->shift }}</span>
                                </div>
                                <h4 class="news-info__title">
                                    <a href="{{ $room->course ? route('site.courses.show', $room->course) : route('site.courses.index') }}">
                                        {{ $room->name }} — {{ $room->course->name ?? 'Curso' }}
                                    </a>
                                </h4>
                                <div class="news-info__text">
                                    <p>
                                        Turno: {{ $room->shift }}
                                        @if ($room->start_time && $room->end_time)
                                            ({{ substr((string) $room->start_time, 0, 5) }} - {{ substr((string) $room->end_time, 0, 5) }})
                                        @endif
                                        • Vagas disponíveis: {{ $room->availableSeats() }}
                                    </p>
                                </div>
                                <a href="{{ route('site.enrollment.create', ['course_id' => $room->course_id, 'shift' => $room->shift]) }}" class="news-info__btn">
                                    Pré-Inscrever
                                </a>
                            </div>
                        @empty
                            <div class="news-info__post">
                                <div class="news-info__date-block">
                                    <p>{{ now()->format('d') }}</p>
                                    <span>{{ now()->format('M') }}</span>
                                </div>
                                <h4 class="news-info__title">
                                    <a href="{{ route('site.enrollment.create') }}">Novas Turmas em Formação</a>
                                </h4>
                                <div class="news-info__text">
                                    <p>Submeta a sua pré-inscrição online para ser notificado assim que a próxima turma iniciar.</p>
                                </div>
                                <a href="{{ route('site.enrollment.create') }}" class="news-info__btn">Fazer Pré-Inscrição</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
