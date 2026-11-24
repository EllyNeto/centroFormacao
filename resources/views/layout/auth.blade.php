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
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#5B4CE6">
    <title>@yield('title', 'Academia')</title>

    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('icons/fontawesome/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ $assetUrl('css/auth.css') }}" rel="stylesheet">

    <script src="{{ $assetUrl('js/theme-init.js') }}"></script>
    <script src="{{ $assetUrl('js/auth.js') }}" defer></script>
</head>
<body data-theme-version="{{ $_COOKIE['version'] ?? 'light' }}">
    <main class="cf-auth-page">
        <div class="cf-auth-shell">
            {{-- Painel Institucional Academia (fiel à referência visual) --}}
            <aside class="cf-auth-brand">
                <div class="cf-auth-brand-top">
                    <a href="{{ route('login') }}" class="cf-auth-logo" aria-label="Academia">
                        <span class="cf-auth-logo-mark">
                            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                            </svg>
                        </span>
                        <span class="cf-auth-logo-text">Academia</span>
                    </a>

                    <h1 class="cf-auth-headline">Gestão Académica mais simples, eficiente e moderna.</h1>
                    <p class="cf-auth-lead">Centralize cursos, turmas, matrículas e finanças num único painel intuitivo.</p>

                    <ul class="cf-auth-features">
                        <li>
                            <span class="cf-auth-check"><i class="fa fa-check"></i></span>
                            <span>Gestão de Cursos</span>
                        </li>
                        <li>
                            <span class="cf-auth-check"><i class="fa fa-check"></i></span>
                            <span>Gestão de Matrículas</span>
                        </li>
                        <li>
                            <span class="cf-auth-check"><i class="fa fa-check"></i></span>
                            <span>Controlo Financeiro</span>
                        </li>
                        <li>
                            <span class="cf-auth-check"><i class="fa fa-check"></i></span>
                            <span>Relatórios Inteligentes</span>
                        </li>
                    </ul>
                </div>

                <div class="cf-auth-brand-badge">
                    <i class="fa fa-line-chart"></i>
                    <span>Impulsionando a Educação em Angola</span>
                </div>
            </aside>

            {{-- Painel de Formulário --}}
            <section class="cf-auth-form-pane">
                <div class="cf-auth-topbar">
                    <span class="cf-auth-restricted-pill">
                        <i class="fa fa-shield" aria-hidden="true"></i>
                        <span>Acesso Restrito</span>
                    </span>

                    <button type="button" class="cf-auth-theme-btn dz-theme-mode" aria-label="Alternar modo claro e escuro" title="Alternar tema">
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
                </div>

                @yield('content')
            </section>
        </div>
    </main>
</body>
</html>
