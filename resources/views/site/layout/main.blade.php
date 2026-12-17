{{-- Layout Principal do Site Institucional do Centro de Formação (site/layout/main.blade.php) --}}
@php
    $siteAsset = static function (string $relativePath): string {
        $fullPath = public_path('site/'.$relativePath);
        $version = file_exists($fullPath) ? (string) filemtime($fullPath) : '1';

        return asset('site/'.$relativePath).'?v='.$version;
    };
@endphp
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="@yield('meta_description', 'Centro de Formação Profissional — Cursos presenciais e pré-inscrição online.')">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="theme-color" content="#1D4ED8">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Centro de Formação | Início')</title>

    {{-- Favicon --}}
    <link rel="shortcut icon" href="{{ asset('site/favicon.ico') }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('site/favicon.ico') }}">

    {{-- Bootstrap v3.3.7 --}}
    <link rel="stylesheet" href="{{ $siteAsset('css/bootstrap.min.css') }}">

    {{-- Font Awesome 4.7.0 --}}
    <link rel="stylesheet" href="{{ $siteAsset('css/font-awesome.min.css') }}">

    {{-- Owl Carousel --}}
    <link rel="stylesheet" href="{{ $siteAsset('css/owl.carousel.min.css') }}">

    {{-- Folha de estilo principal do tema SmartEdu --}}
    <link rel="stylesheet" href="{{ $siteAsset('css/style.css') }}">

    {{-- Ajustes complementares do site do Centro de Formação --}}
    <link rel="stylesheet" href="{{ $siteAsset('css/site-custom.css') }}">

    @stack('styles')
</head>
<body class="@yield('body_class')">
    <div class="wrapp-content">
        {{-- Cabeçalho e Navegação Principal --}}
        @include('site.layout.header')

        {{-- Conteúdo Principal da Página --}}
        <main class="content-row @yield('main_class')">
            @yield('content')
        </main>

        {{-- Rodapé Institucional --}}
        @include('site.layout.footer')
    </div>

    {{-- Scripts Base do Template --}}
    <script src="{{ $siteAsset('js/jquery/jquery-2.2.4.min.js') }}"></script>
    <script src="{{ $siteAsset('js/plugins/jquery.superfish.min.js') }}"></script>
    <script src="{{ $siteAsset('js/plugins/jquery.owl.carousel.min.js') }}"></script>

    @stack('scripts')

    <script src="{{ $siteAsset('js/main.js') }}"></script>
</body>
</html>
