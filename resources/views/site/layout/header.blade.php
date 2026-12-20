{{-- Cabeçalho Fixo e Navegação Objectiva do Site Público (site/layout/header.blade.php) --}}
@php
    $isHome = request()->routeIs('site.home');
    $sectionHref = static fn (string $anchor): string => $isHome ? '#'.$anchor : route('site.home').'#'.$anchor;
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
                    <span class="text-xs font-medium text-slate-500">Centro de Formação</span>
                </span>
            </a>

            {{-- Navegação Principal (Desktop) --}}
            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navegação principal">
                <a href="{{ route('site.home') }}" @if ($isHome) data-nav-section="inicio" @endif class="rounded-lg px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-950">
                    Início
                </a>
                <a href="{{ $sectionHref('cursos') }}" @if ($isHome) data-nav-section="cursos" @endif class="rounded-lg px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-950">
                    Cursos
                </a>
                <a href="{{ $sectionHref('como-funciona') }}" @if ($isHome) data-nav-section="como-funciona" @endif class="rounded-lg px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-950">
                    Como Funciona
                </a>
                <a href="{{ $sectionHref('consultar-inscricao') }}" @if ($isHome) data-nav-section="consultar-inscricao" @endif class="rounded-lg px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-950">
                    Consultar Inscrição
                </a>
                <a href="{{ $sectionHref('contactos') }}" @if ($isHome) data-nav-section="contactos" @endif class="rounded-lg px-3.5 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-950">
                    Contactos
                </a>
            </nav>

            {{-- Acções Rápidas --}}
            <div class="flex items-center gap-2.5">
                <a
                    href="{{ $sectionHref('inscricao') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-600/20 transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                >
                    <span>Fazer Inscrição</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"></path>
                        <path d="m12 5 7 7-7 7"></path>
                    </svg>
                </a>

                <button
                    type="button"
                    data-mobile-menu-toggle
                    aria-expanded="false"
                    aria-controls="site-mobile-menu"
                    aria-label="Abrir menu de navegação"
                    class="inline-flex size-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 transition hover:bg-slate-100 lg:hidden"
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
            <a href="{{ route('site.home') }}" data-mobile-link class="block rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-950">
                Início
            </a>
            <a href="{{ $sectionHref('cursos') }}" data-mobile-link class="block rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-950">
                Cursos
            </a>
            <a href="{{ $sectionHref('como-funciona') }}" data-mobile-link class="block rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-950">
                Como Funciona
            </a>
            <a href="{{ $sectionHref('consultar-inscricao') }}" data-mobile-link class="block rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-950">
                Consultar Inscrição
            </a>
            <a href="{{ $sectionHref('contactos') }}" data-mobile-link class="block rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-950">
                Contactos
            </a>
            <div class="pt-2">
                <a href="{{ $sectionHref('inscricao') }}" data-mobile-link class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">
                    Fazer Inscrição Online
                </a>
            </div>
        </div>
    </div>
</header>
