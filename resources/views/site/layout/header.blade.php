{{-- Cabeçalho Fixo e Navegação Multi-Página do Site Público (site/layout/header.blade.php) --}}
@php
    $isHome = request()->routeIs('site.home');
    $isEnrollment = request()->routeIs('site.enrollment.*');
    $isConsult = request()->routeIs('site.consult.*');
    $isGraduates = request()->routeIs('site.graduates.*') || request()->routeIs('site.certificates.*');
@endphp

<header class="site-no-print sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4 sm:h-18">
            {{-- Marca Institucional --}}
            <a href="{{ route('site.home') }}" class="group flex items-center gap-3 focus:outline-none">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm shadow-brand-600/25 transition group-hover:bg-brand-700">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                    </svg>
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="text-base font-bold tracking-tight text-slate-950">Academia</span>
                    <span class="text-xs font-medium text-slate-500">Centro de Formação Profissional MH,LDA</span>
                </span>
            </a>

            {{-- Navegação Principal (Desktop)
            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navegação principal">
                <a
                    href="{{ route('site.home') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-medium transition {{ $isHome ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' }}"
                >
                    Início
                </a>
                <a
                    href="{{ route('site.enrollment.create') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-medium transition {{ $isEnrollment ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' }}"
                >
                    Inscreva-se
                </a>
                <a
                    href="{{ route('site.consult.index') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-medium transition {{ $isConsult ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' }}"
                >
                    Consultar Inscrição
                </a>
            </nav>

            {{-- Botão do Menu Mobile 
            <div class="flex items-center lg:hidden">
                <button
                    type="button"
                    data-mobile-menu-toggle
                    aria-expanded="false"
                    aria-controls="site-mobile-menu"
                    aria-label="Abrir menu de navegação"
                    class="inline-flex size-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:bg-slate-100"
                >
                    <svg data-icon-open class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" x2="20" y1="6" y2="6"></line>
                        <line x1="4" x2="20" y1="12" y2="12"></line>
                        <line x1="4" x2="20" y1="18" y2="18"></line>
                    </svg>
                    <svg data-icon-close class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Menu Mobile --}}
    <div id="site-mobile-menu" data-mobile-menu class="hidden border-t border-slate-200 bg-white lg:hidden">
        <div class="mx-auto max-w-7xl space-y-1 px-4 py-4 sm:px-6">
            <a
                href="{{ route('site.home') }}"
                data-mobile-link
                class="block rounded-xl px-3.5 py-2.5 text-sm font-medium transition {{ $isHome ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-950' }}"
            >
                Início
            </a>
            <a
                href="{{ route('site.enrollment.create') }}"
                data-mobile-link
                class="block rounded-xl px-3.5 py-2.5 text-sm font-medium transition {{ $isEnrollment ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-950' }}"
            >
                Inscreva-se
            </a>
            <a
                href="{{ route('site.consult.index') }}"
                data-mobile-link
                class="block rounded-xl px-3.5 py-2.5 text-sm font-medium transition {{ $isConsult ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-950' }}"
            >
                Consultar Inscrição
            </a>
            <a
                href="{{ route('site.graduates.index') }}"
                data-mobile-link
                class="block rounded-xl px-3.5 py-2.5 text-sm font-medium transition {{ $isGraduates ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-950' }}"
            >
                Finalistas e Certificados
            </a>
        </div>
    </div>
</header>
