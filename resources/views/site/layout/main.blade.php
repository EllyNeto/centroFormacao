{{-- Layout Principal do Site Público do Centro de Formação (site/layout/main.blade.php) --}}
<!DOCTYPE html>
<html lang="pt-AO" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'Centro de Formação Profissional — Consulte cursos activos, turmas abertas e faça a sua inscrição online em minutos.')">
    <meta name="theme-color" content="#18181B">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Centro de Formação | Formação Profissional & Inscrição Online')</title>

    <link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
    <link rel="icon" href="{{ asset('images/favicon.png') }}?v=2" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}?v=2">

    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/site.css', 'resources/js/site.js'])

    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-white text-slate-900 antialiased selection:bg-brand-600 selection:text-white @yield('body_class')">
    @include('site.layout.header')

    <main class="flex-1 @yield('main_class')">
        @yield('content')
    </main>

    @include('site.layout.footer')

    @stack('scripts')
</body>
</html>
