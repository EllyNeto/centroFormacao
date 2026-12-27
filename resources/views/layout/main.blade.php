{{-- Detecção condicional de pacotes CSS/JS necessários para a rota actual e versionamento de assets --}}
@php
    /**
     * Gera um marcador de versão estável baseado na data de modificação real do ficheiro (filemtime),
     * permitindo cache eficaz no navegador (evitando re-download de todos os assets a cada clique).
     */
    $assetUrl = static function (string $relativePath): string {
        $fullPath = public_path($relativePath);
        $version = file_exists($fullPath) ? (string) filemtime($fullPath) : '1';

        return asset($relativePath).'?v='.$version;
    };

    $needsDataTables = request()->routeIs(
        'course.index',
        'classroom.index',
        'teacher.index',
        'room.index',
        'enrollment.index',
        'registration.index',
        'student.index',
        'payment.index',
        'user.index',
        'activity-log.index',
    );
    $needsCharts = request()->routeIs('dashboard.*', 'report.*');
    $needsSelect2 = request()->routeIs(
        'enrollment.create',
        'enrollment.edit',
        'room.create',
        'room.edit'
    );
    $needsPaymentCss = request()->routeIs('dashboard.*', 'payment.*', 'registration.*', 'student.*', 'room.*', 'report.*', 'user.*');
    $needsReportChartsJs = request()->routeIs('dashboard.*', 'report.*', 'room.show');
@endphp
<!DOCTYPE html>
<html lang="pt-AO">
<head>
{{-- Layout Principal SaaS do Centro de Formação (layout/main.blade.php) --}}
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="author" content="Equipa de Desenvolvimento - Centro de Formação">
	<meta name="robots" content="noindex, nofollow">
	<meta name="keywords" content="academia, centro de formação, educação, gestão escolar, admin dashboard, instituição de ensino">
	<meta name="description" content="Academia - Sistema Integrado de Gestão do Centro de Formação para administração de cursos, formandos, matrículas e finanças">
	<meta property="og:title" content="Academia : Sistema de Gestão Educacional">
	<meta property="og:description" content="Academia - Gestão Académica mais simples, eficiente e moderna">
	<meta property="og:image" content="{{ asset('images/logo.png') }}">
	<meta name="format-detection" content="telephone=no">

	<!-- Mobile Specific -->
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#1D4ED8">

	<!-- Page Title Here -->
	<title>@yield('title', 'Academia : Sistema de Gestão Educacional')</title>

	<!-- Preconnect e Tipografia Única Institucional (Poppins com display=swap) -->
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

	<!-- FAVICONS ICON -->
	<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
	<link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}?v=2">

	<!-- Dependências CSS essenciais carregadas em paralelo (sem cadeia @import) -->
	<link href="{{ asset('icons/fontawesome/css/all.min.css') }}" rel="stylesheet">
	<link href="{{ asset('vendor/metismenu/css/metisMenu.min.css') }}" rel="stylesheet">
	<link href="{{ asset('vendor/sweetalert2/dist/sweetalert2.min.css') }}" rel="stylesheet">

	<!-- Style css base do tema -->
	<link href="{{ $assetUrl('css/style.css') }}" rel="stylesheet">

	@if ($needsDataTables)
		<link href="{{ asset('vendor/datatables/css/jquery.dataTables.min.css') }}" rel="stylesheet">
	@endif

	@if ($needsSelect2)
		<link href="{{ asset('vendor/select2/css/select2.min.css') }}" rel="stylesheet">
	@endif

	<!-- Estilos dos módulos carregados sob demanda (após style.css) -->
	@if (request()->routeIs('teacher.*'))
		<link href="{{ $assetUrl('css/teacher-form.css') }}" rel="stylesheet">
	@endif
	@if (request()->routeIs('room.*'))
		<link href="{{ $assetUrl('css/turma-form.css') }}" rel="stylesheet">
	@endif
	@if (request()->routeIs('enrollment.*'))
		<link href="{{ $assetUrl('css/enrollment-form.css') }}" rel="stylesheet">
	@endif
	@if (request()->routeIs('registration.create', 'registration.edit', 'payment.create'))
		<link href="{{ $assetUrl('css/registration-form.css') }}" rel="stylesheet">
	@endif
	@if ($needsPaymentCss)
		<link href="{{ $assetUrl('css/payment-form.css') }}" rel="stylesheet">
	@endif

	{{-- Folhas de Estilo Institucionais: Estrutura, Selects e Tema Visual Academia SaaS + Animações --}}
	<link href="{{ $assetUrl('css/custom-tables.css') }}" rel="stylesheet">
	<link href="{{ $assetUrl('css/custom-selects.css') }}" rel="stylesheet">
	<link href="{{ $assetUrl('css/academia-theme.css') }}" rel="stylesheet">

	<!-- Script de Inicialização e Persistência do Modo Escuro (executa antes da pintura para evitar flash) -->
	<script src="{{ $assetUrl('js/theme-init.js') }}"></script>

	@stack('styles')
</head>
<body data-theme-version="{{ $_COOKIE['version'] ?? 'light' }}">

	{{-- Barra de Progresso Superior para Navegação Fluida entre Ecrãs --}}
	<div id="cfPageProgress" class="cf-page-progress" aria-hidden="true"></div>

    {{-- Invólucro principal: cabeçalho, menu lateral, conteúdo da vista e rodapé --}}
    <div id="main-wrapper" class="show @yield('wrapper_class', '')">
		<div class="wallet-bar-close"></div>
		@include('layout.header')
		@include('layout.menu')
		<main class="cf-page-stage">
			@yield('content')
		</main>
		@include('layout.footer')

		{{-- Barra de Navegação Inferior Fixa para Mobile (fiel à referência Academia) --}}
		<nav class="cf-mobile-bottom-nav d-md-none" aria-label="Navegação rápida móvel">
			<a href="{{ route('dashboard.index') }}" class="cf-bottom-nav-item {{ request()->routeIs('dashboard.*') ? 'is-active' : '' }}">
				<span class="cf-bottom-nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
						<polyline points="9 22 9 12 15 12 15 22"></polyline>
					</svg>
				</span>
				<span class="cf-bottom-nav-label">Dashboard</span>
			</a>
			<a href="{{ route('course.index') }}" class="cf-bottom-nav-item {{ request()->routeIs('course.*') ? 'is-active' : '' }}">
				<span class="cf-bottom-nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
						<path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
					</svg>
				</span>
				<span class="cf-bottom-nav-label">Cursos</span>
			</a>
			<a href="{{ route('registration.index') }}" class="cf-bottom-nav-item {{ request()->routeIs('registration.*', 'enrollment.*', 'student.*') ? 'is-active' : '' }}">
				<span class="cf-bottom-nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<rect x="2" y="4" width="20" height="16" rx="2"></rect>
						<circle cx="8" cy="10" r="2"></circle>
						<path d="M5.5 16c.6-1.5 1.5-2 2.5-2s1.9.5 2.5 2"></path>
						<line x1="14" y1="10" x2="19" y2="10"></line>
						<line x1="14" y1="14" x2="18" y2="14"></line>
					</svg>
				</span>
				<span class="cf-bottom-nav-label">Matrículas</span>
			</a>
			<a href="{{ route('payment.index') }}" class="cf-bottom-nav-item {{ request()->routeIs('payment.*', 'report.*') ? 'is-active' : '' }}">
				<span class="cf-bottom-nav-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<rect x="2" y="5" width="20" height="14" rx="2"></rect>
						<line x1="2" y1="10" x2="22" y2="10"></line>
					</svg>
				</span>
				<span class="cf-bottom-nav-label">Pagamentos</span>
			</a>
		</nav>
	</div>

    {{-- Scripts base, bibliotecas carregadas sob demanda e módulos específicos de página --}}
	<script src="{{ asset('vendor/global/global.min.js') }}"></script>
	<script src="{{ asset('vendor/sweetalert2/dist/sweetalert2.min.js') }}"></script>

	@if ($needsCharts)
		<script src="{{ asset('vendor/chart.js/Chart.bundle.min.js') }}"></script>
	@endif

	@if ($needsDataTables)
		<script src="{{ asset('vendor/datatables/js/jquery.dataTables.min.js') }}"></script>
		<script src="{{ $assetUrl('js/plugins-init/datatables.init.js') }}"></script>
	@endif

	@if ($needsSelect2)
		<script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
	@endif

	@if (request()->routeIs('course.create', 'course.edit'))
		<script src="{{ $assetUrl('js/course-form.js') }}"></script>
	@endif
	@if (request()->routeIs('room.create', 'room.edit'))
		<script src="{{ $assetUrl('js/turma-form.js') }}"></script>
	@endif
	@if (request()->routeIs('enrollment.create', 'enrollment.edit', 'teacher.create', 'teacher.edit'))
		<script src="{{ $assetUrl('js/document-type-form.js') }}"></script>
	@endif
	@if (request()->routeIs('enrollment.create', 'enrollment.edit'))
		<script src="{{ $assetUrl('js/enrollment-form.js') }}"></script>
	@endif
	@if (request()->routeIs('registration.create', 'registration.edit'))
		<script src="{{ $assetUrl('js/registration-form.js') }}"></script>
	@endif
	@if (request()->routeIs('payment.create', 'payment.edit'))
		<script src="{{ $assetUrl('js/payment-form.js') }}"></script>
	@endif
	@if ($needsReportChartsJs)
		<script src="{{ $assetUrl('js/report-charts.js') }}"></script>
	@endif
	@if (request()->routeIs('dashboard.*'))
		<script src="{{ asset('vendor/raphael/raphael.min.js') }}"></script>
		<script src="{{ asset('vendor/morris/morris.min.js') }}"></script>
		<script src="{{ $assetUrl('js/dashboard-init.js') }}"></script>
	@endif

	@stack('scripts')

	<script src="{{ asset('js/custom.min.js') }}"></script>
	<script src="{{ $assetUrl('js/dlabnav-init.js') }}"></script>
	<script src="{{ $assetUrl('js/table-dropdown.js') }}"></script>
	<script src="{{ $assetUrl('js/academia-ui.js') }}"></script>
</body>
</html>
