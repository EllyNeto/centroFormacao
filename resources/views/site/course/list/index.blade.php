{{-- Catálogo Completo de Cursos (site/course/list/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Cursos Disponíveis | Centro de Formação')

@section('content')
    <section class="border-b border-slate-200/80 bg-slate-50/70 py-10 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('site.home') }}" class="hover:text-brand-600">Início</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900">Cursos</span>
            </nav>
            <div class="mt-3 flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Catálogo de Cursos</h1>
                    <p class="mt-2 text-sm text-slate-600">Explore os cursos activos e faça a sua inscrição online.</p>
                </div>

                <form action="{{ route('site.courses.index') }}" method="GET" class="flex w-full gap-2 md:max-w-md">
                    @if ($selectedArea !== 'all')
                        <input type="hidden" name="area" value="{{ $selectedArea }}">
                    @endif
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Pesquisar curso por nome ou descrição..."
                        class="h-11 flex-1 rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"
                    >
                    <button type="submit" class="rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Pesquisar
                    </button>
                </form>
            </div>

            @php
                $areaDotClasses = [
                    'all' => 'bg-slate-400',
                    \App\Models\Course::AREA_TECHNOLOGY => 'bg-sky-400',
                    \App\Models\Course::AREA_ADMINISTRATION => 'bg-emerald-400',
                    \App\Models\Course::AREA_OTHER => 'bg-violet-400',
                ];

                $areaBadgeClasses = [
                    \App\Models\Course::AREA_TECHNOLOGY => 'bg-slate-950/75 text-sky-100 ring-1 ring-sky-400/35',
                    \App\Models\Course::AREA_ADMINISTRATION => 'bg-slate-950/75 text-emerald-100 ring-1 ring-emerald-400/35',
                    \App\Models\Course::AREA_OTHER => 'bg-slate-950/75 text-violet-100 ring-1 ring-violet-400/35',
                ];
            @endphp

            {{-- Filtros por Área Formativa --}}
            <div class="mt-6 inline-flex flex-wrap items-center gap-1 rounded-2xl border border-slate-200/90 bg-white p-1.5 shadow-2xs" role="group" aria-label="Filtrar cursos por área">
                @foreach ($areaFilters as $key => $label)
                    @php
                        $isSelected = $selectedArea === $key;
                        $queryParams = array_filter([
                            'q' => $search !== '' ? $search : null,
                            'area' => $key !== 'all' ? $key : null,
                        ], fn (?string $value): bool => $value !== null);
                    @endphp
                    <a
                        href="{{ route('site.courses.index', $queryParams) }}"
                        aria-current="{{ $isSelected ? 'true' : 'false' }}"
                        class="site-category-pill"
                    >
                        <span class="size-2 rounded-full {{ $areaDotClasses[$key] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                        <span>{{ $label }}</span>
                        <span class="site-category-count">{{ $areaCounts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($courses->isNotEmpty())
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($courses as $course)
                        @php
                            $courseAreaKey = $course->resolvedArea();
                        @endphp
                        <article class="site-course-card group flex flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xs hover:border-slate-300 hover:shadow-xl hover:shadow-slate-950/10">
                            {{-- Capa do curso obtida via `Course::coverImageUrl()` --}}
                            <div class="relative aspect-[16/10] w-full overflow-hidden bg-slate-100">
                                <img
                                    src="{{ $course->coverImageUrl() }}"
                                    alt="{{ $course->name }}"
                                    loading="lazy"
                                    class="site-course-img size-full object-cover"
                                >
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/15 to-transparent"></div>
                                <span class="absolute top-3 right-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold backdrop-blur-md {{ $areaBadgeClasses[$courseAreaKey] ?? 'bg-slate-950/75 text-white ring-1 ring-white/20' }}">
                                    <span class="size-1.5 rounded-full {{ $areaDotClasses[$courseAreaKey] ?? 'bg-slate-300' }}" aria-hidden="true"></span>
                                    {{ $course->areaLabel() }}
                                </span>
                                <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-slate-900 shadow-sm backdrop-blur-md">
                                    <svg class="size-3.5 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                    {{ $course->formattedDuration(true) }}
                                </span>
                            </div>

                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex-1">
                                    <h2 class="text-[1.025rem] font-bold leading-snug tracking-tight text-slate-950 transition group-hover:text-brand-700">
                                        {{ $course->name }}
                                    </h2>
                                    <p class="mt-2.5 line-clamp-3 text-[13px] leading-relaxed text-slate-600">
                                        {{ $course->description ?: 'Curso de formação profissional com foco prático.' }}
                                    </p>
                                </div>

                                <div class="mt-5 border-t border-slate-100 pt-4">
                                    <a href="{{ route('site.enrollment.create', ['course_id' => $course->id]) }}" class="group/cta inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-brand-700">
                                        <span>Inscrever-me</span>
                                        <svg class="size-3.5 transition-transform duration-200 group-hover/cta:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 12h14"></path>
                                            <path d="m12 5 7 7-7 7"></path>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($courses->hasPages())
                    <div class="mt-10 flex items-center justify-center gap-2">
                        @if ($courses->onFirstPage())
                            <span class="rounded-xl border border-slate-200 px-4 py-2 text-sm text-slate-400">Anterior</span>
                        @else
                            <a href="{{ $courses->previousPageUrl() }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Anterior</a>
                        @endif

                        <span class="px-3 text-sm font-medium text-slate-600">
                            Página {{ $courses->currentPage() }} de {{ $courses->lastPage() }}
                        </span>

                        @if ($courses->hasMorePages())
                            <a href="{{ $courses->nextPageUrl() }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Seguinte</a>
                        @else
                            <span class="rounded-xl border border-slate-200 px-4 py-2 text-sm text-slate-400">Seguinte</span>
                        @endif
                    </div>
                @endif
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center">
                    <h2 class="text-lg font-semibold text-slate-950">Nenhum curso encontrado</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        @if ($search !== '' && $selectedArea !== 'all')
                            Não foram encontrados cursos na área "{{ $areaFilters[$selectedArea] ?? $selectedArea }}" correspondentes a "{{ $search }}".
                        @elseif ($search !== '')
                            Não foram encontrados cursos correspondentes a "{{ $search }}".
                        @elseif ($selectedArea !== 'all')
                            De momento não existem cursos publicados na área "{{ $areaFilters[$selectedArea] ?? $selectedArea }}".
                        @else
                            De momento não existem cursos publicados.
                        @endif
                    </p>
                    <a href="{{ route('site.courses.index') }}" class="mt-5 inline-flex items-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                        Ver Todos os Cursos
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
