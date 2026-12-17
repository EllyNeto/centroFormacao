{{-- Cabeçalho e Menu Principal do Site (site/layout/header.blade.php) --}}
@php
    $isHome = request()->routeIs('site.home');
    $contactEmail = config('mail.contact_address') ?: config('mail.from.address', 'secretaria@academia.ao');
@endphp
<header class="wrapp-header">
    {{-- Barra Superior de Contactos e Acesso Administrativo --}}
    <div class="info-box-01">
        <div class="container">
            <div class="row">
                <div class="col-sm-4 col-md-4 col-lg-4 text-sm-center">
                    <ul class="social-list-01">
                        <li>
                            <a href="{{ route('site.contact.index') }}" aria-label="Facebook">
                                <i class="fa fa-facebook" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('site.contact.index') }}" aria-label="Instagram">
                                <i class="fa fa-instagram" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('site.contact.index') }}" aria-label="LinkedIn">
                                <i class="fa fa-linkedin" aria-hidden="true"></i>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('site.contact.index') }}" aria-label="Email">
                                <i class="fa fa-envelope" aria-hidden="true"></i>
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="col-sm-8 col-md-8 col-lg-8 text-sm-center text-right">
                    <div class="contact-block-01">
                        <a class="contact-block-01__email" href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                        <p class="contact-block-01__phone">+244 923 000 000</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Barra de Navegação Principal --}}
    <div class="main-nav">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <a href="{{ route('site.home') }}" class="logo">
                        <img src="{{ asset($isHome ? 'site/img/logo_white.png' : 'site/img/logo_dark.png') }}" alt="{{ config('app.name', 'Centro de Formação') }}">
                    </a>

                    <div class="main-nav__btn">
                        <div class="icon-left"></div>
                        <div class="icon-right"></div>
                    </div>

                    <div class="search-block">
                        <button class="search-btn" type="button">Pesquisar</button>
                        <form action="{{ route('site.courses.index') }}" method="GET" class="search-block__form">
                            <input class="search-block__form-text" type="text" name="q" value="{{ request('q') }}" placeholder="Pesquisar curso...">
                        </form>
                    </div>

                    <ul class="main-nav__list">
                        <li class="{{ request()->routeIs('site.home') ? 'active' : '' }}">
                            <a href="{{ route('site.home') }}">Início</a>
                        </li>
                        <li class="{{ request()->routeIs('site.courses.*') ? 'active' : '' }}">
                            <a href="{{ route('site.courses.index') }}">Cursos</a>
                        </li>
                        <li class="{{ request()->routeIs('site.about') ? 'active' : '' }}">
                            <a href="{{ route('site.about') }}">Sobre Nós</a>
                        </li>
                        <li class="{{ request()->routeIs('site.teachers.*') ? 'active' : '' }}">
                            <a href="{{ route('site.teachers.index') }}">Formadores</a>
                        </li>
                        <li class="{{ request()->routeIs('site.enrollment.*') ? 'active' : '' }}">
                            <a href="{{ route('site.enrollment.create') }}">Pré-Inscrição</a>
                        </li>
                        <li class="{{ request()->routeIs('site.contact.*') ? 'active' : '' }}">
                            <a href="{{ route('site.contact.index') }}">Contactos</a>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Zona Hero Opcional (usada na Página Inicial) --}}
            @yield('hero')
        </div>
    </div>
</header>
