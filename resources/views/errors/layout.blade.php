{{--
    Layout Base de Páginas de Erro HTTP (errors/layout.blade.php)
    Descrição: Apresenta mensagens de erro amigáveis com suporte a tema claro/escuro
               e navegação segura de retorno conforme o estado de autenticação.
--}}
{{-- Resolução de versionamento de assets e estado de autenticação para redireccionamento seguro --}}
@php
    $assetUrl = static function (string $relativePath): string {
        $fullPath = public_path($relativePath);
        $version = file_exists($fullPath) ? (string) filemtime($fullPath) : '1';

        return asset($relativePath).'?v='.$version;
    };

    $isAuthenticated = false;
    $currentUser = null;

    try {
        $isAuthenticated = \Illuminate\Support\Facades\Auth::check();
        $currentUser = $isAuthenticated ? \Illuminate\Support\Facades\Auth::user() : null;
    } catch (\Throwable) {
        $isAuthenticated = false;
        $currentUser = null;
    }

    try {
        $homeUrl = $isAuthenticated ? route('dashboard.index') : route('login');
    } catch (\Throwable) {
        $homeUrl = url('/');
    }
@endphp
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    {{-- Metadados, tipografia, folha de estilo e scripts de tema/erro --}}
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1D4ED8">
    <title>@yield('code', 'Erro') — @yield('title', 'Academia')</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ $assetUrl('css/errors.css') }}" rel="stylesheet">

    <script src="{{ $assetUrl('js/theme-init.js') }}"></script>
    <script src="{{ $assetUrl('js/errors.js') }}" defer></script>
</head>
<body data-theme-version="{{ $_COOKIE['version'] ?? 'light' }}">
    <div class="cf-error-page cf-error-tone-@yield('tone', 'primary')">
        {{-- Barra superior com logótipo e alternador de modo claro/escuro --}}
        <header class="cf-error-topbar">
            <a href="{{ $homeUrl }}" class="cf-error-brand" aria-label="Academia">
                <span class="cf-error-brand-mark">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                </span>
                <span>Academia</span>
            </a>

            <button type="button" class="cf-error-theme-btn dz-theme-mode" aria-label="Alternar modo claro e escuro" title="Alternar tema">
                <svg id="icon-light" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="5"></circle>
                    <line x1="12" y1="1" x2="12" y2="3"></line>
                    <line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line>
                    <line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                </svg>
                <svg id="icon-dark" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
            </button>
        </header>

        {{-- Cartão central com ícone, código HTTP, descrição e acções de retorno --}}
        <main class="cf-error-main">
            <section class="cf-error-card" aria-labelledby="error-title">
                {{-- Ícone ilustrativo do estado de erro --}}
                <div class="cf-error-visual" aria-hidden="true">
                    <span class="cf-error-halo"></span>
                    <span class="cf-error-icon-box">
                        @yield('icon')
                    </span>
                </div>

                {{-- Distintivo com o código numérico HTTP --}}
                <div class="cf-error-code-pill">
                    <span class="cf-error-code-dot" aria-hidden="true"></span>
                    <span>Erro @yield('code')</span>
                </div>

                {{-- Título e mensagem explicativa --}}
                <h1 id="error-title" class="cf-error-title">@yield('title')</h1>
                <p class="cf-error-description">@yield('message')</p>

                {{-- Metadados opcionais (ex.: perfil actual no erro 403) --}}
                @hasSection('meta')
                    <div class="cf-error-meta">
                        @yield('meta')
                    </div>
                @endif

                {{-- Botões de acção personalizados ou botões padrão de retorno --}}
                <div class="cf-error-actions">
                    @hasSection('actions')
                        @yield('actions')
                    @else
                        <a href="{{ $homeUrl }}" class="cf-error-btn cf-error-btn-primary">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                <polyline points="9 22 9 12 15 12 15 22"></polyline>
                            </svg>
                            <span>{{ $isAuthenticated ? 'Voltar ao Painel' : 'Ir para o Login' }}</span>
                        </a>
                        <button type="button" class="cf-error-btn cf-error-btn-secondary" data-error-back data-fallback-url="{{ $homeUrl }}">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="19" y1="12" x2="5" y2="12"></line>
                                <polyline points="12 19 5 12 12 5"></polyline>
                            </svg>
                            <span>Página Anterior</span>
                        </button>
                    @endif
                </div>
            </section>
        </main>

        {{-- Rodapé institucional da página de erro --}}
        <footer class="cf-error-footer">
            Academia &bull; Sistema de Gestão Académica
        </footer>
    </div>
</body>
</html>
