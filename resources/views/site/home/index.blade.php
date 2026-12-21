{{-- Landing Page Principal do Site Público (site/home/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Centro de Formação | Cursos Profissionais & Inscrição Online')
@section('meta_description', 'Centro de Formação Profissional — Explore os nossos cursos e conclua a sua inscrição online em poucos minutos.')

@section('content')
    @php
        $contactEmail = config('mail.contact_address') ?: config('mail.from.address', 'secretaria@academia.ao');
        $activeCourseId = (string) old('course_id', $selectedCourseId ?? '');
        $activeShift = (string) old('shift', $selectedShift ?? 'Manhã');
        $firstCourse = $coursesPayload[0] ?? null;
    @endphp

    {{-- 1. HERO DINÂMICO --}}
    <section id="inicio" class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-brand-900 to-slate-950 text-white">
        <div class="site-grid-pattern pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>
        <div class="site-float-slow pointer-events-none absolute -top-24 right-10 size-96 rounded-full bg-brand-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-20 size-80 rounded-full bg-sky-400/15 blur-3xl" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8 lg:py-24">
            <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
                {{-- Coluna Principal --}}
                <div class="lg:col-span-7" data-reveal>
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-brand-100 backdrop-blur-sm">
                        <span class="size-2 animate-pulse rounded-full bg-emerald-400"></span>
                        <span>Inscrições Online Abertas &middot; Processo 100% Digital</span>
                    </div>

                    <h1 class="mt-5 text-4xl font-bold tracking-tight text-white sm:text-5xl lg:text-[3.35rem] lg:leading-[1.08]">
                        Escolha o seu curso e faça a
                        <span class="bg-gradient-to-r from-brand-400 to-sky-300 bg-clip-text text-transparent">inscrição online</span>
                        em minutos.
                    </h1>

                    <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-300 sm:text-lg">
                        Formação prática certificada para impulsionar a sua carreira. Pesquise o curso ideal, registe a sua candidatura sem filas e receba o código de confirmação directamente no seu email.
                    </p>

                    {{-- Pesquisa Instantânea 
                    <form data-hero-search-form class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="relative flex-1">
                            <svg class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.3-4.3"></path>
                            </svg>
                            <input
                                type="search"
                                data-hero-search-input
                                placeholder="Que curso pretende frequentar? Pesquise aqui..."
                                class="h-13 w-full rounded-xl border border-white/15 bg-white/95 pr-4 pl-11 text-sm text-slate-900 shadow-lg transition placeholder:text-slate-500 focus:border-brand-400 focus:ring-4 focus:ring-brand-500/30 focus:outline-none"
                            >
                        </div>
                        <button
                            type="submit"
                            class="inline-flex h-13 shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-semibold text-white shadow-lg shadow-brand-600/30 transition hover:bg-brand-500"
                        >
                            <span>Procurar</span>
                        </button>
                    </form>--}}

                    {{-- Acções Directas 
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a
                            href="#inscricao"
                            class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-slate-950 shadow-sm transition hover:bg-brand-50"
                        >
                            <span>Fazer Inscrição</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14"></path>
                                <path d="m12 5 7 7-7 7"></path>
                            </svg>
                        </a>
                        <a
                            href="#consultar-inscricao"
                            class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/5 px-5 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/15"
                        >
                            <span>Consultar Inscrição</span>
                        </a>
                    </div>--}}

                    {{-- Indicadores Compactos Animados --}}
                    <dl class="mt-10 grid max-w-md grid-cols-3 gap-6 border-t border-white/10 pt-7">
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Cursos </dt>
                            <dd class="mt-1 text-2xl font-bold text-white" data-count-up="{{ $stats['courses'] }}">{{ $stats['courses'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Candidaturas</dt>
                            <dd class="mt-1 text-2xl font-bold text-brand-400" data-count-up="{{ max($stats['enrollments'], 1) }}" data-count-suffix="+">{{ number_format(max($stats['enrollments'], 1), 0, ',', '.') }}+</dd>
                        </div>
                         {{-- Indicadores Compactos Animados 
                        <div>
                            <dt class="text-xs font-medium text-slate-400">Turnos</dt>
                            <dd class="mt-1 text-2xl font-bold text-white">3</dd>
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
                                <p class="text-xs font-semibold tracking-wider text-brand-400 uppercase">Curso em Destaque</p>
                                <h2 data-carousel-title class="mt-1.5 text-xl font-bold text-white">{{ $firstCourse['name'] }}</h2>
                                <p data-carousel-description class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-300">
                                    {{ $firstCourse['description'] }}
                                </p>

                                <div class="mt-5 flex items-center justify-between gap-3">
                                      {{--<button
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
                            <a href="#inscricao" class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-brand-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-500">
                                Começar Inscrição
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 2. CATÁLOGO DINÂMICO DE CURSOS (ESTÉTICA COM IMAGEM + CARGA HORÁRIA) --}}
    <section id="cursos" class="py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between" data-reveal>
                <div>
                    <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Oferta Formativa</p>
                    <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                        Nossos Cursos Disponíveis
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm text-slate-600 sm:text-base">
                        Explore os cursos activos, filtre por carga horária e clique em «Inscrever-me» para preencher automaticamente a sua inscrição.
                    </p>
                </div>
                <p class="text-sm font-medium text-slate-500" data-courses-count>
                    A mostrar {{ $courses->count() }} {{ $courses->count() === 1 ? 'curso' : 'cursos' }}
                </p>
            </div>

            {{-- Barra Dinâmica de Pesquisa, Filtro por Carga Horária e Ordenação --}}
            <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50/80 p-4" data-reveal>
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="relative flex-1 lg:max-w-md">
                        <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.3-4.3"></path>
                        </svg>
                        <input
                            type="search"
                            data-course-search
                            placeholder="Filtrar curso por nome ou descrição..."
                            class="h-10.5 w-full rounded-xl border border-slate-300 bg-white pr-4 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-3 focus:ring-brand-600/15 focus:outline-none"
                        >
                    </div>

                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar por carga horária">
                        @php
                            $durationFilters = [
                                'all' => 'Todos',
                                'short' => 'Até 40h',
                                'medium' => '41h – 80h',
                                'long' => 'Mais de 80h',
                            ];
                        @endphp
                        @foreach ($durationFilters as $key => $label)
                            <button
                                type="button"
                                data-duration-filter="{{ $key }}"
                                aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}"
                                class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $key === 'all' ? 'bg-brand-600 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-100' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <div class="shrink-0">
                        <label for="course-sort" class="sr-only">Ordenar cursos</label>
                        <select
                            id="course-sort"
                            data-course-sort
                            class="h-10.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 focus:border-brand-600 focus:ring-3 focus:ring-brand-600/15 focus:outline-none lg:w-52"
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
                        <article
                            data-course-card
                            data-course-id="{{ $course->id }}"
                            data-name="{{ mb_strtolower($course->name) }}"
                            data-description="{{ mb_strtolower((string) $course->description) }}"
                            data-duration="{{ (int) $course->duration }}"
                            data-order="{{ $index }}"
                            data-reveal
                            data-reveal-delay="{{ ($index % 4) * 60 }}"
                            class="site-course-card group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-brand-300 hover:shadow-xl hover:shadow-slate-900/10"
                        >
                            {{-- Imagem de capa do curso resolvida automaticamente por `Course::coverImageUrl()` a partir de `public/site/img/courses/` --}}
                            <div class="relative aspect-[16/10] w-full overflow-hidden bg-slate-100">
                                <img
                                    src="{{ $course->coverImageUrl() }}"
                                    alt="{{ $course->name }}"
                                    loading="lazy"
                                    class="site-course-img size-full object-cover"
                                >
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>
                                <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-lg bg-white/95 px-2.5 py-1 text-xs font-bold text-slate-900 shadow-xs backdrop-blur-sm">
                                    <svg class="size-3.5 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                    {{ $course->duration }} Horas
                                </span>
                            </div>

                            {{-- Conteúdo Limpo --}}
                            <div class="flex flex-1 flex-col justify-between p-5">
                                <div>
                                    <h3 class="text-base font-bold leading-snug text-slate-950 transition group-hover:text-brand-600">
                                        {{ $course->name }}
                                    </h3>
                                    <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                        {{ $course->description ?: 'Formação profissional prática orientada para o mercado de trabalho.' }}
                                    </p>
                                </div>

                                <div class="mt-5 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4">
                                    <button
                                        type="button"
                                        data-open-course-modal="{{ $course->id }}"
                                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                                    >
                                        Detalhes
                                    </button>
                                    <button
                                        type="button"
                                        data-select-course="{{ $course->id }}"
                                        class="inline-flex items-center justify-center rounded-xl bg-brand-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-brand-700"
                                    >
                                        Inscrever-me
                                    </button>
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
                    <a href="#contactos" class="mt-5 inline-flex items-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Contactar Secretaria
                    </a>
                </div>
            @endif
        </div>
    </section>

    {{-- 3. COMO FUNCIONA (4 PASSOS OBJECTIVOS) 
    <section id="como-funciona" class="border-y border-slate-200/80 bg-slate-50/70 py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl" data-reveal>
                <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Processo Simples</p>
                <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Como funciona a inscrição online</h2>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @php
                    $steps = [
                        ['num' => '01', 'title' => 'Escolha o Curso', 'text' => 'Consulte os cursos disponíveis, a carga horária e seleccione o turno da sua preferência.'],
                        ['num' => '02', 'title' => 'Submeta os Dados', 'text' => 'Preencha os seus dados no formulário online em menos de 2 minutos, sem deslocações.'],
                        ['num' => '03', 'title' => 'Receba o Código', 'text' => 'Recebe de imediato no seu email o código oficial da inscrição (INS-XXXX).'],
                        ['num' => '04', 'title' => 'Acompanhe Online', 'text' => 'Consulte o estado da sua inscrição a qualquer momento com o código e número do BI.'],
                    ];
                @endphp
                @foreach ($steps as $idx => $step)
                    <div data-reveal data-reveal-delay="{{ $idx * 70 }}" class="group rounded-2xl border border-slate-200 bg-white p-6 transition hover:-translate-y-1 hover:border-brand-300 hover:shadow-md">
                        <span class="inline-flex size-10 items-center justify-center rounded-xl bg-brand-50 text-sm font-bold text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                            {{ $step['num'] }}
                        </span>
                        <h3 class="mt-4 text-base font-bold text-slate-950">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $step['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. INSCRIÇÃO ONLINE INTEGRADA --}}
    <section id="inscricao" class="py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                {{-- Formulário Principal --}}
                <div class="lg:col-span-7" data-reveal>
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Candidatura Digital</p>
                        <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">
                            Inscrição Online
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Preencha os seus dados e receba imediatamente o código oficial da inscrição no seu email.
                        </p>

                        @if ($errors->any())
                            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                                <p class="font-semibold">Por favor, corrija os seguintes erros antes de submeter:</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                                {{ session('error') }}
                            </div>
                        @endif

                        <form action="{{ route('site.enrollment.store') }}" method="POST" data-enrollment-form class="mt-6 space-y-5" novalidate>
                            @csrf
                            <input type="hidden" name="source" value="home">

                            <div>
                                <label for="enroll_name" class="block text-sm font-semibold text-slate-900">
                                    Nome Completo <span class="text-red-600">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="enroll_name"
                                    name="name"
                                    value="{{ old('name') }}"
                                    placeholder="Ex.: Ana Maria dos Santos"
                                    required
                                    class="mt-1.5 h-11.5 w-full rounded-xl border {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-4 focus:outline-none"
                                >
                                @error('name')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="enroll_bi" class="block text-sm font-semibold text-slate-900">
                                        Número do BI <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="enroll_bi"
                                        name="number_of_identify"
                                        value="{{ old('number_of_identify') }}"
                                        placeholder="Ex.: 007654321LA045"
                                        data-uppercase-input
                                        required
                                        class="mt-1.5 h-11.5 w-full rounded-xl border {{ $errors->has('number_of_identify') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 uppercase placeholder:normal-case placeholder:text-slate-400 focus:ring-4 focus:outline-none"
                                    >
                                    @error('number_of_identify')
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="enroll_gender" class="block text-sm font-semibold text-slate-900">
                                        Género <span class="text-red-600">*</span>
                                    </label>
                                    <select
                                        id="enroll_gender"
                                        name="gender"
                                        required
                                        class="mt-1.5 h-11.5 w-full rounded-xl border {{ $errors->has('gender') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 focus:ring-4 focus:outline-none"
                                    >
                                        <option value="">Seleccione o género</option>
                                        @foreach ($genders as $gender)
                                            <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
                                        @endforeach
                                    </select>
                                    @error('gender')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="enroll_email" class="block text-sm font-semibold text-slate-900">
                                        Endereço de Email <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        id="enroll_email"
                                        name="email"
                                        value="{{ old('email') }}"
                                        placeholder="seu.email@exemplo.com"
                                        required
                                        class="mt-1.5 h-11.5 w-full rounded-xl border {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-4 focus:outline-none"
                                    >
                                    @error('email')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="enroll_phone" class="block text-sm font-semibold text-slate-900">
                                       Contacto<span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        type="tel"
                                        id="enroll_phone"
                                        name="phone"
                                        value="{{ old('phone') }}"
                                        placeholder="Ex.: 923123456"
                                        required
                                        class="mt-1.5 h-11.5 w-full rounded-xl border {{ $errors->has('phone') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-4 focus:outline-none"
                                    >
                                    @error('phone')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label for="enroll_course" class="block text-sm font-semibold text-slate-900">
                                    Curso Pretendido <span class="text-red-600">*</span>
                                </label>
                                <select
                                    id="enroll_course"
                                    name="course_id"
                                    data-enrollment-course
                                    required
                                    class="mt-1.5 h-11.5 w-full rounded-xl border {{ $errors->has('course_id') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 focus:ring-4 focus:outline-none"
                                >
                                    <option value="">Seleccione um curso disponível</option>
                                    @foreach ($courses as $course)
                                        <option
                                            value="{{ $course->id }}"
                                            @selected($activeCourseId === (string) $course->id)
                                        >
                                            {{ $course->name }} 
                                        </option>
                                    @endforeach
                                </select>
                                @error('course_id')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <span class="block text-sm font-semibold text-slate-900">
                                    Turno Preferencial <span class="text-red-600">*</span>
                                </span>
                                <div class="mt-2 grid grid-cols-3 gap-3">
                                    @foreach ($shifts as $shiftOption)
                                        <label class="cursor-pointer">
                                            <input
                                                type="radio"
                                                name="shift"
                                                value="{{ $shiftOption }}"
                                                data-enrollment-shift
                                                @checked($activeShift === $shiftOption)
                                                class="peer sr-only"
                                                required
                                            >
                                            <span class="flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-semibold text-slate-700 transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-600/20 hover:bg-slate-50">
                                                {{ $shiftOption }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('shift')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="pt-2">
                                <button
                                    type="submit"
                                    data-submit-btn
                                    class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-6 text-sm font-semibold text-white shadow-sm shadow-brand-600/20 transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-70"
                                >
                                    <span>Submeter Inscrição Online</span>
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m12 5 7 7-7 7"></path>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Painel Visual Dinâmico da Candidatura --}}
                <div class="space-y-6 lg:col-span-5" data-reveal data-reveal-delay="100">
                    <div data-enrollment-summary class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition">
                        {{-- Começa oculto (`hidden`) e sem `src`; quando o utilizador selecciona um curso, `site.js` preenche `data-summary-image` com a capa do curso e remove `hidden` --}}
                        <div data-summary-image-wrap class="hidden aspect-[16/9] w-full overflow-hidden bg-slate-100">
                            <img data-summary-image src="" alt="" class="size-full object-cover">
                        </div>

                        <div class="p-6">
                            <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Resumo </p>
                            <h3 data-summary-title class="mt-2 text-xl font-bold text-slate-950">
                                Seleccione um curso no formulário
                            </h3>
                            <p data-summary-description class="mt-2 text-sm leading-relaxed text-slate-600">
                                Ao escolher o curso pretendido, verá aqui o resumo imediato da sua candidatura.
                            </p>

                            <dl class="mt-5 grid grid-cols-2 gap-3 rounded-2xl bg-slate-50 p-4">
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Carga Horária</dt>
                                    <dd data-summary-duration class="mt-0.5 text-lg font-bold text-slate-950">—</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-medium text-slate-500">Turno Escolhido</dt>
                                    <dd data-summary-shift class="mt-0.5 text-lg font-bold text-brand-600">{{ $activeShift }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <div class="rounded-3xl bg-slate-950 p-6 text-white">
                        <h3 class="text-base font-bold">Vantagens da Inscrição Online</h3>
                        <ul class="mt-4 space-y-3 text-sm text-slate-300">
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 size-4 shrink-0 text-brand-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span>Código oficial de inscrição enviado na hora para o seu email.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 size-4 shrink-0 text-brand-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span>Sem filas presenciais na secretaria para iniciar o processo.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 size-4 shrink-0 text-brand-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span>Consulta imediata do estado da candidatura directamente abaixo.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. CONSULTA INSTANTÂNEA DO ESTADO DA INSCRIÇÃO --}}
    <section id="consultar-inscricao" class="pb-16 sm:pb-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" data-reveal>
            <div class="rounded-3xl bg-slate-950 p-6 text-white shadow-xl sm:p-10">
                <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-5">
                        <p class="text-xs font-semibold tracking-wider text-brand-400 uppercase">Acompanhamento Online</p>
                        <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                            Consulte o estado da sua inscrição
                        </h2>
                        <p class="mt-2.5 text-sm leading-relaxed text-slate-300">
                            Introduza o código recebido por email ou o seu número do Bilhete de Identidade para acompanhar o estado da candidatura.
                        </p>
                    </div>

                    <div class="lg:col-span-7">
                        <form
                            data-lookup-form
                            data-lookup-url="{{ route('site.enrollment.lookup') }}"
                            class="flex flex-col gap-3 sm:flex-row"
                            novalidate
                        >
                            <div class="flex-1">
                                <label for="lookup_query" class="sr-only">Código da Inscrição ou Número do BI</label>
                                <input
                                    type="text"
                                    id="lookup_query"
                                    name="query"
                                    data-uppercase-input
                                    placeholder="Digite o código (ex.: INS-0001) ou o número do BI"
                                    required
                                    class="h-12 w-full rounded-xl border border-slate-700 bg-slate-900 px-4 text-sm text-white uppercase placeholder:normal-case placeholder:text-slate-400 focus:border-brand-500 focus:ring-3 focus:ring-brand-500/30 focus:outline-none"
                                >
                            </div>
                            <button
                                type="submit"
                                data-lookup-submit
                                class="inline-flex h-12 shrink-0 items-center justify-center rounded-xl bg-brand-600 px-7 text-sm font-semibold text-white transition hover:bg-brand-500 disabled:opacity-60"
                            >
                                Consultar
                            </button>
                        </form>

                        <div data-lookup-feedback class="mt-4 hidden"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. CONTACTOS DIRECTOS --}}
    <section id="contactos" class="border-t border-slate-200/80 bg-slate-50/70 py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                <div class="lg:col-span-5" data-reveal>
                    <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Atendimento</p>
                    <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Fale Connosco</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">
                        Tem dúvidas sobre os cursos ou sobre o processo de inscrição? Envie-nos uma mensagem directa.
                    </p>

                    <div class="mt-8 space-y-4">
                        <div class="flex items-start gap-3.5 rounded-2xl border border-slate-200 bg-white p-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-slate-950">Secretaria</p>
                                <p class="text-sm text-slate-600">Luanda, Angola &middot; Seg–Sex, 08:00 às 17:00</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5 rounded-2xl border border-slate-200 bg-white p-4">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-slate-950">Telefone &amp; Email</p>
                                <p class="text-sm text-slate-600">+244 923 000 000 &middot; <a href="mailto:{{ $contactEmail }}" class="font-medium text-brand-600 hover:underline">{{ $contactEmail }}</a></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-7" data-reveal data-reveal-delay="80">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        @if (session('contact_success'))
                            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
                                {{ session('contact_success') }}
                            </div>
                        @endif

                        @if (session('contact_error'))
                            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">
                                {{ session('contact_error') }}
                            </div>
                        @endif

                        @if ($errors->contact->any())
                            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                                <p class="font-semibold">Verifique os campos da mensagem:</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    @foreach ($errors->contact->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('site.contact.send') }}" method="POST" class="space-y-4" novalidate>
                            @csrf
                            <input type="hidden" name="source" value="home">

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="home_contact_name" class="block text-sm font-semibold text-slate-900">Nome Completo <span class="text-red-600">*</span></label>
                                    <input
                                        type="text"
                                        id="home_contact_name"
                                        name="name"
                                        value="{{ $errors->contact->any() ? old('name') : '' }}"
                                        placeholder="O seu nome"
                                        required
                                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label for="home_contact_email" class="block text-sm font-semibold text-slate-900">Email <span class="text-red-600">*</span></label>
                                    <input
                                        type="email"
                                        id="home_contact_email"
                                        name="email"
                                        value="{{ $errors->contact->any() ? old('email') : '' }}"
                                        placeholder="seu.email@exemplo.com"
                                        required
                                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="home_contact_phone" class="block text-sm font-semibold text-slate-900">Telefone</label>
                                    <input
                                        type="tel"
                                        id="home_contact_phone"
                                        name="phone"
                                        value="{{ $errors->contact->any() ? old('phone') : '' }}"
                                        placeholder="Ex.: 923123456"
                                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"
                                    >
                                </div>
                                <div>
                                    <label for="home_contact_subject" class="block text-sm font-semibold text-slate-900">Assunto <span class="text-red-600">*</span></label>
                                    <input
                                        type="text"
                                        id="home_contact_subject"
                                        name="subject"
                                        value="{{ $errors->contact->any() ? old('subject') : '' }}"
                                        placeholder="Ex.: Dúvida sobre inscrição"
                                        required
                                        class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="home_contact_message" class="block text-sm font-semibold text-slate-900">Mensagem <span class="text-red-600">*</span></label>
                                <textarea
                                    id="home_contact_message"
                                    name="message"
                                    rows="4"
                                    placeholder="Escreva a sua questão..."
                                    required
                                    class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none"
                                >{{ $errors->contact->any() ? old('message') : '' }}</textarea>
                            </div>

                            <button
                                type="submit"
                                class="inline-flex h-11.5 items-center justify-center rounded-xl bg-slate-950 px-6 text-sm font-semibold text-white transition hover:bg-brand-600"
                            >
                                Enviar Mensagem
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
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

    {{-- Dados dos cursos em JSON (incluindo o URL da capa em `image`) lidos por `resources/js/site.js` para alimentar o carrossel, o resumo da inscrição e o modal --}}
    <script id="site-courses-data" type="application/json">@json($coursesPayload)</script>
@endsection
