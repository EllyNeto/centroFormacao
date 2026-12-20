{{--
    Layout de Autenticação (layout/auth.blade.php)
    Descrição: Estrutura minimalista dos ecrãs públicos de Login, Recuperação e
               Redefinição de Palavra-passe com versionamento de assets (cache-busting).
--}}
{{-- Função auxiliar para versionamento automático de assets locais por filemtime --}}
@php
    $assetUrl = static function (string $relativePath): string {
        $fullPath = public_path($relativePath);
        $version = file_exists($fullPath) ? (string) filemtime($fullPath) : '1';

        return asset($relativePath).'?v='.$version;
    };
@endphp
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    {{-- Metadados de página, favicon, tipografia, estilos e script de autenticação --}}
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1D4ED8">
    <title>@yield('title', 'Login — Academia')</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('icons/fontawesome/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ $assetUrl('css/auth.css') }}" rel="stylesheet">

    <script src="{{ $assetUrl('js/auth.js') }}" defer></script>
</head>
<body>
    {{-- Cenário centralizado para os formulários de autenticação --}}
    <main class="cf-auth-scene">
        <section class="cf-auth-container">
            {{-- Cabeçalho institucional da marca Academia --}}
            <header class="cf-auth-brand">
                <span class="cf-auth-emblem" aria-hidden="true">
                    <svg class="cf-auth-emblem-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                </span>
                <div class="cf-auth-brand-copy">
                    <span class="cf-auth-brand-name">Academia</span>
                    <span class="cf-auth-brand-tagline">Centro de Formação Profissional</span>
                </div>
            </header>

            {{-- Conteúdo específico da vista filha (login, esqueci senha ou redefinição) --}}
            @yield('content')
        </section>
    </main>
</body>
</html>
