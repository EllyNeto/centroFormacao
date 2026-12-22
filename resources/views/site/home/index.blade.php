{{-- Página Inicial do Site Público (site/home/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Centro de Formação | Cursos Profissionais & Inscrição Online')
@section('meta_description', 'Centro de Formação Profissional — Explore os nossos cursos e conclua a sua inscrição online em poucos minutos.')

@section('content')
    @php
        $firstCourse = $coursesPayload[0] ?? null;
    @endphp

    {{-- 1. HERO DINÂMICO --}}
    <section
        id="inicio"
        data-enroll-base-url="{{ route('site.enrollment.create') }}"
        class="relative overflow-hidden bg-gradient-to-br from-black via-zinc-900 to-zinc-950 text-white"
    >
        <div class="site-grid-pattern pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>
        <div class="site-float-slow pointer-events-none absolute -top-24 right-10 size-96 rounded-full bg-white/8 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-20 size-80 rounded-full bg-zinc-400/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8 lg:py-24">
            <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
                {{-- Coluna Principal --}}
                <div class="lg:col-span-7" data-reveal>
                   
                    <h1 class="mt-5 text-4xl font-bold tracking-tight text-white sm:text-5xl lg:text-[3.35rem] lg:leading-[1.08]">
                        Escolha o seu curso e faça a
                        <span class="underline decoration-zinc-400 decoration-2 underline-offset-8">inscrição online</span>
                        em minutos.
                    </h1>

                    <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-300 sm:text-lg">
                        Formação prática certificada para impulsionar a sua carreira. Explore o catálogo de cursos, registe a sua candidatura sem filas e acompanhe o estado da inscrição online.
                    </p>

                    {{-- Acções Directas para as Páginas Dedicadas --}}
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('site.enrollment.create') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-slate-950 shadow-sm transition hover:bg-brand-50"
                        >
                            <span>Fazer Inscrição</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14"></path>
                                <path d="m12 5 7 7-7 7"></path>
                            </svg>
                        </a>
                        <a
                            href="{{ route('site.consult.index') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/5 px-5 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/15"
                        >
                            <span>Consultar Inscrição</span>
                        </a>
                    </div>

                    {{-- Indicadores Compactos Animados 
                    <dl class="mt-10 grid max-w-md grid-cols-2 gap-6 border-t border-white/10 pt-7">
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Cursos</dt>
                            <dd class="mt-1 text-2xl font-bold text-white" data-count-up="{{ $stats['courses'] }}">{{ $stats['courses'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Candidaturas</dt>
                            <dd class="mt-1 text-2xl font-bold text-white" data-count-up="{{ max($stats['enrollments'], 1) }}" data-count-suffix="+">{{ number_format(max($stats['enrollments'], 1), 0, ',', '.') }}+</dd>
                        </div>
                    </dl>--}}
                </div>

                {{-- Carrossel Interactivo de Cursos em Destaque --}}
                <div class="lg:col-span-5" data-reveal data-reveal-delay="120">
                    @if ($firstCourse)
                        <div data-hero-carousel class="overflow-hidden rounded-3xl border border-white/15 bg-white/10 shadow-2xl backdrop-blur-md">
                            {{-- Imagem do slide actual do carrossel: inicia com a capa do primeiro curso e é trocada dinamicamente por `resources/js/site.js` via `data-carousel-image` --}}
                            <div class="relative aspect-[16/10] w-full overflow-hidden bg-slate-900">
                                <img
                                    data-carousel-image
                                    src="{{ $firstCourse['image'] }}"
                                    alt="{{ $firstCourse['name'] }}"
                                    class="size-full object-cover transition duration-500"
                                >
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-transparent"></div>

                                <div class="absolute top-4 right-4 left-4 flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-950/75 px-3 py-1 text-xs font-semibold text-white backdrop-blur-sm">
                                        <svg class="size-3.5 text-brand-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <span data-carousel-duration>{{ $firstCourse['duration'] }} Horas</span>
                                    </span>
                                    <span data-carousel-index class="rounded-full bg-white/15 px-2.5 py-1 font-mono text-[11px] font-semibold text-white backdrop-blur-sm">
                                        01 / {{ str_pad((string) min(count($coursesPayload), 6), 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                </div>
                            </div>

                            <div class="p-6">
                                <p class="text-xs font-semibold tracking-wider text-zinc-400 uppercase">Curso em Destaque</p>
                                <h2 data-carousel-title class="mt-1.5 text-xl font-bold text-white">{{ $firstCourse['name'] }}</h2>
                                <p data-carousel-description class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-300">
                                    {{ $firstCourse['description'] }}
                                </p>

                                <div class="mt-5 flex items-center justify-between gap-3">
                                   {{-- <button
                                        type="button"
                                        data-carousel-enroll
                                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-brand-500"
                                    >
                                        <span>Inscrever-me neste curso</span>
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M5 12h14"></path>
                                            <path d="m12 5 7 7-7 7"></path>
                                        </svg>
                                    </button>--}}

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            data-carousel-prev
                                            aria-label="Curso anterior"
                                            class="inline-flex size-9 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-white transition hover:bg-white/20"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="m15 18-6-6 6-6"></path>
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            data-carousel-next
                                            aria-label="Próximo curso"
                                            class="inline-flex size-9 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-white transition hover:bg-white/20"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="m9 18 6-6-6-6"></path>
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <div data-carousel-dots class="mt-5 flex items-center gap-1.5"></div>
                            </div>
                        </div>
                    @else
                        <div class="rounded-3xl border border-white/15 bg-white/10 p-7 backdrop-blur-md">
                            <p class="text-xs font-semibold tracking-wider text-brand-400 uppercase">Inscrição Digital</p>
                            <h2 class="mt-2 text-2xl font-bold text-white">Rápido, simples e sem filas</h2>
                            <p class="mt-2 text-sm leading-relaxed text-slate-300">
                                Registe a sua candidatura online e receba de imediato o código oficial de acompanhamento no seu endereço de email.
                            </p>
                            <a href="{{ route('site.enrollment.create') }}" class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-brand-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-500">
                                Começar Inscrição
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 2. CATÁLOGO DINÂMICO DE CURSOS --}}
    <section id="cursos" class="py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between" data-reveal>
                <div>
                    <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Oferta Formativa</p>
                    <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                        Nossos Cursos Disponíveis
                    </h2>
                </div>
                <p class="text-sm font-medium text-slate-500" data-courses-count>
                    A mostrar {{ $courses->count() }} {{ $courses->count() === 1 ? 'curso' : 'cursos' }}
                </p>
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

            {{-- Barra Dinâmica de Pesquisa, Filtro por Área e Ordenação --}}
            <div class="mt-8 rounded-3xl border border-slate-200/80 bg-slate-50/90 p-3.5 shadow-xs sm:p-4" data-reveal>
                <div class="flex flex-col gap-3.5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="relative flex-1 lg:max-w-sm">
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.3-4.3"></path>
                        </svg>
                        <input
                            type="search"
                            data-course-search
                            placeholder="Filtrar curso por nome ou descrição..."
                            class="h-11 w-full rounded-2xl border border-slate-200/90 bg-white pr-4 pl-10 text-sm text-slate-900 shadow-2xs placeholder:text-slate-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/12 focus:outline-none"
                        >
                    </div>

                    <div class="inline-flex flex-wrap items-center gap-1 rounded-2xl border border-slate-200/90 bg-white p-1.5 shadow-2xs" role="group" aria-label="Filtrar por área">
                        @foreach ($areaFilters as $key => $label)
                            <button
                                type="button"
                                data-area-filter="{{ $key }}"
                                aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}"
                                class="site-category-pill"
                            >
                                <span class="size-2 rounded-full {{ $areaDotClasses[$key] ?? 'bg-slate-400' }}" aria-hidden="true"></span>
                                <span>{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="shrink-0">
                        <label for="course-sort" class="sr-only">Ordenar cursos</label>
                        <select
                            id="course-sort"
                            data-course-sort
                            class="h-11 w-full rounded-2xl border border-slate-200/90 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-2xs focus:border-brand-600 focus:ring-4 focus:ring-brand-600/12 focus:outline-none lg:w-52"
                        >
                            <option value="featured">Ordenar: Destaque</option>
                            <option value="duration-asc">Menor Carga Horária</option>
                            <option value="duration-desc">Maior Carga Horária</option>
                            <option value="name-asc">Nome (A–Z)</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Grelha de Cartões de Cursos --}}
            @if ($courses->isNotEmpty())
                <div data-courses-grid class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($courses as $index => $course)
                        @php
                            $courseAreaKey = $course->resolvedArea();
                        @endphp
                        <article
                            data-course-card
                            data-course-id="{{ $course->id }}"
                            data-name="{{ mb_strtolower($course->name) }}"
                            data-area="{{ $courseAreaKey }}"
                            data-description="{{ mb_strtolower((string) $course->description) }}"
                            data-duration="{{ $course->durationInHoursForSorting() }}"
                            data-order="{{ $index }}"
                            data-reveal
                            data-reveal-delay="{{ ($index % 4) * 60 }}"
                            class="site-course-card group flex flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xs hover:border-slate-300 hover:shadow-xl hover:shadow-slate-950/10"
                        >
                            {{-- Imagem de capa do curso resolvida por `Course::coverImageUrl()` --}}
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

                            {{-- Conteúdo do Cartão --}}
                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex-1">
                                    <h3 class="text-[1.025rem] font-bold leading-snug tracking-tight text-slate-950 transition group-hover:text-brand-700">
                                        {{ $course->name }}
                                    </h3>
                                    <p class="mt-2.5 line-clamp-3 text-[13px] leading-relaxed text-slate-600">
                                        {{ $course->description ?: 'Formação profissional prática orientada para o mercado de trabalho.' }}
                                    </p>
                                </div>

                                <div class="mt-5 border-t border-slate-100 pt-4">
                                    <a
                                        href="{{ route('site.enrollment.create', ['course_id' => $course->id]) }}"
                                        class="group/cta inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-brand-700"
                                    >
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

                {{-- Estado Vazio de Filtros --}}
                <div data-courses-empty class="mt-8 hidden rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center">
                    <h3 class="text-base font-semibold text-slate-950">Nenhum curso corresponde aos filtros seleccionados</h3>
                    <p class="mt-1 text-sm text-slate-600">Experimente limpar os filtros ou pesquisar por outro termo.</p>
                    <button
                        type="button"
                        data-reset-course-filters
                        class="mt-4 inline-flex items-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700"
                    >
                        Limpar Filtros
                    </button>
                </div>
            @else
                <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-10 text-center">
                    <h3 class="text-lg font-semibold text-slate-950">Catálogo de cursos em actualização</h3>
                    <p class="mt-2 text-sm text-slate-600">Estamos a preparar novos cursos. Contacte-nos para receber informações em primeira mão.</p>
                    <a href="{{ route('site.contact.index') }}" class="mt-5 inline-flex items-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Contactar Secretaria
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- 3. ACESSO RÁPIDO AOS PROCESSOS DEDICADOS 
    <section class="border-t border-slate-200/80 bg-slate-50/70 py-14 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" data-reveal>
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Candidatura Digital</p>
                        <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-950">Pronto para iniciar a sua formação?</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            Aceda à página de inscrição online, escolha o curso e o turno preferencial e receba de imediato o recibo oficial da sua candidatura.
                        </p>
                    </div>
                    <div class="mt-6">
                        <a
                            href="{{ route('site.enrollment.create') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-brand-600/20 transition hover:bg-brand-700"
                        >
                            <span>Ir para Inscrição Online</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14"></path>
                                <path d="m12 5 7 7-7 7"></path>
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="flex flex-col justify-between rounded-3xl bg-slate-950 p-6 text-white shadow-sm sm:p-8">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-brand-400 uppercase">Acompanhamento Online</p>
                        <h2 class="mt-1.5 text-2xl font-bold tracking-tight">Já submeteu a sua inscrição?</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-300">
                            Consulte o estado actual da sua candidatura na página dedicada usando o código oficial (INS-XXXX) ou o número do Bilhete de Identidade.
                        </p>
                    </div>
                    <div class="mt-6">
                        <a
                            href="{{ route('site.consult.index') }}"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/20"
                        >
                            <span>Consultar Estado da Inscrição</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14"></path>
                                <path d="m12 5 7 7-7 7"></path>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>--}}
    </section>

    {{-- MODAL DINÂMICO DE DETALHES DO CURSO (APENAS IMAGEM, NOME, DESCRIÇÃO E CARGA HORÁRIA) --}}
    <dialog id="course-detail-modal" data-course-modal class="site-modal m-auto w-[min(92vw,38rem)] overflow-hidden rounded-3xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl">
        {{-- O atributo `src` da imagem (`data-modal-image`) é preenchido via JavaScript ao abrir o modal com o URL `course.image` vindo de `#site-courses-data` --}}
        <div class="relative aspect-[16/9] w-full overflow-hidden bg-slate-100">
            <img data-modal-image src="" alt="" class="size-full object-cover">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent"></div>

            <button
                type="button"
                data-close-course-modal
                aria-label="Fechar detalhes do curso"
                class="absolute top-4 right-4 inline-flex size-9 items-center justify-center rounded-xl bg-slate-950/60 text-white backdrop-blur-sm transition hover:bg-slate-950"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>

            <div class="absolute right-5 bottom-4 left-5">
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/95 px-2.5 py-1 text-xs font-bold text-slate-900">
                    <svg class="size-3.5 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span data-modal-duration></span>
                </span>
                <h3 data-modal-title class="mt-2 text-2xl font-bold text-white"></h3>
            </div>
        </div>

        <div class="p-6">
            <p data-modal-description class="text-sm leading-relaxed text-slate-600"></p>
        </div>

        <div class="flex flex-col-reverse gap-2.5 border-t border-slate-100 bg-slate-50/70 p-5 sm:flex-row sm:items-center sm:justify-end">
            <button
                type="button"
                data-close-course-modal
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
            >
                Fechar
            </button>

            <button
                type="button"
                data-modal-enroll-btn
                class="inline-flex items-center justify-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700"
            >
                Inscrever-me neste Curso
            </button>
        </div>
    </dialog>

    {{-- Dados dos cursos em JSON (incluindo o URL da capa em `image`) lidos por `resources/js/site.js` para alimentar o carrossel e o modal de detalhes --}}
    <script id="site-courses-data" type="application/json">@json($coursesPayload)</script>
@endsection
