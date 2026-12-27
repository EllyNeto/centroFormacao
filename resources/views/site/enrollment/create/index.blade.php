{{-- Página Dedicada de Inscrição Online (site/enrollment/create/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Inscrição Online | Centro de Formação')
@section('meta_description', 'Preencha o formulário de inscrição online, seleccione o seu curso e turno e receba o código oficial no seu email.')

@section('content')
    @php
        $activeCourseId = (string) old('course_id', $selectedCourseId ?? '');
        $activeShift = (string) old('shift', $selectedShift ?? 'Manhã');
        $activeDocumentType = old('document_type', 'bi');

        $documentPlaceholders = [
            'bi' => 'Ex.: 007654321LA045',
            'passaporte' => 'Ex.: N1234567',
            'cartao_residencia' => 'Ex.: CR00123456',
            'cedula_pessoal' => 'Ex.: CP123456/2024',
            'carta_conducao' => 'Ex.: CC12345678',
        ];

        $documentHints = [
            'bi' => 'Formato angolano (9 dígitos + 2 letras + 3 dígitos).',
            'passaporte' => 'Número do passaporte (5 a 20 caracteres alfanuméricos).',
            'cartao_residencia' => 'Número do Cartão de Residência (5 a 25 caracteres válidos).',
            'cedula_pessoal' => 'Número da Cédula Pessoal (4 a 25 caracteres válidos).',
            'carta_conducao' => 'Número da Carta de Condução (5 a 25 caracteres válidos).',
        ];

        if (! array_key_exists($activeDocumentType, $documentPlaceholders)) {
            $activeDocumentType = 'bi';
        }

        // Constrói o payload JSON dos cursos (incluindo o URL público da capa em `image`)
        // para actualizar a pré-visualização lateral em `resources/js/site.js` quando o curso muda.
        $coursesPayload = $courses->values()->map(function ($course): array {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'description' => $course->description ?: 'Curso de formação profissional orientado para a prática em sala equipada.',
                'duration' => (int) $course->duration,
                'duration_unit' => $course->resolvedDurationUnit(),
                'duration_label' => $course->formattedDuration(true),
                'image' => $course->coverImageUrl(),
            ];
        })->all();
    @endphp

    <section class="border-b border-slate-200/80 bg-slate-50/70 py-10 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('site.home') }}" class="hover:text-brand-600">Início</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900">Inscrição Online</span>
            </nav>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Inscrição Online</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600 sm:text-base">
                Preencha os seus dados abaixo para registar a sua candidatura sem filas presenciais e receber o recibo com o código oficial no seu email.
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                {{-- Formulário Principal --}}
                <div class="lg:col-span-7">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        <form action="{{ route('site.enrollment.store') }}" method="POST" data-enrollment-form class="space-y-5" novalidate>
                            @csrf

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

                            <div>
                                <label for="number_of_identify" class="block text-sm font-semibold text-slate-900">
                                    Documento de Identificação <span class="text-red-600">*</span>
                                </label>
                                <div class="mt-1.5 flex flex-col sm:flex-row">
                                    <select
                                        id="document_type"
                                        name="document_type"
                                        data-document-type-select
                                        data-document-placeholders='@json($documentPlaceholders)'
                                        data-document-hints='@json($documentHints)'
                                        aria-label="Tipo de documento de identificação"
                                        required
                                        class="h-11.5 w-full rounded-t-xl border {{ $errors->has('document_type') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-slate-50 px-3.5 text-sm font-medium text-slate-900 focus:relative focus:z-10 focus:ring-4 focus:outline-none sm:w-60 sm:shrink-0 sm:rounded-l-xl sm:rounded-tr-none"
                                    >
                                        <option value="bi" @selected($activeDocumentType === 'bi')>Bilhete de Identidade (BI)</option>
                                        <option value="passaporte" @selected($activeDocumentType === 'passaporte')>Passaporte</option>
                                        <option value="cartao_residencia" @selected($activeDocumentType === 'cartao_residencia')>Cartão de Residência</option>
                                        <option value="cedula_pessoal" @selected($activeDocumentType === 'cedula_pessoal')>Cédula Pessoal</option>
                                        <option value="carta_conducao" @selected($activeDocumentType === 'carta_conducao')>Carta de Condução</option>
                                    </select>
                                    <input
                                        type="text"
                                        id="number_of_identify"
                                        name="number_of_identify"
                                        value="{{ old('number_of_identify') }}"
                                        placeholder="{{ $documentPlaceholders[$activeDocumentType] }}"
                                        data-document-number-input
                                        data-uppercase-input
                                        required
                                        class="-mt-px h-11.5 w-full rounded-b-xl border {{ $errors->has('number_of_identify') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 uppercase placeholder:normal-case placeholder:text-slate-400 focus:relative focus:z-10 focus:ring-4 focus:outline-none sm:mt-0 sm:-ml-px sm:flex-1 sm:rounded-r-xl sm:rounded-bl-none"
                                    >
                                </div>
                                <p data-document-hint class="mt-1 text-xs text-slate-500">{{ $documentHints[$activeDocumentType] }}</p>
                                @error('document_type')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                                @error('number_of_identify')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="email" class="block text-sm font-semibold text-slate-900">
                                        Endereço de Email <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        id="email"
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
                                    <label for="phone" class="block text-sm font-semibold text-slate-900">
                                        Contacto <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        type="tel"
                                        id="phone"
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

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                                <div class="sm:col-span-1">
                                    <label for="gender" class="block text-sm font-semibold text-slate-900">
                                        Género <span class="text-red-600">*</span>
                                    </label>
                                    <select
                                        id="gender"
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

                                <div class="sm:col-span-2">
                                    <label for="course_id" class="block text-sm font-semibold text-slate-900">
                                        Curso Pretendido <span class="text-red-600">*</span>
                                    </label>
                                    <select
                                        id="course_id"
                                        name="course_id"
                                        data-enrollment-course
                                        required
                                        class="mt-1.5 h-11.5 w-full rounded-xl border {{ $errors->has('course_id') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 focus:ring-4 focus:outline-none"
                                    >
                                        <option value="">Seleccione um curso disponível</option>
                                        @foreach ($courses as $course)
                                            <option value="{{ $course->id }}" @selected($activeCourseId === (string) $course->id)>
                                                {{ $course->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('course_id')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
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

                {{-- Painel Lateral: Pré-visualização Dinâmica e Vantagens --}}
                <div class="space-y-6 lg:col-span-5">
                    <div data-enrollment-summary class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        {{-- Contentor inicialmente oculto; `site.js` injecta `course.image` em `data-summary-image` e mostra a capa assim que um curso é seleccionado --}}
                        <div data-summary-image-wrap class="hidden aspect-[16/9] w-full overflow-hidden bg-slate-100">
                            <img data-summary-image src="" alt="" class="size-full object-cover">
                        </div>
                        <div class="p-6">
                            <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Resumo</p>
                            <h2 data-summary-title class="mt-2 text-xl font-bold tracking-tight text-slate-950">Seleccione um curso no formulário</h2>
                            <div class="mt-3 rounded-2xl border border-slate-200/80 bg-slate-50/80 p-4">
                                <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Descrição do Curso</p>
                                <p data-summary-description class="mt-1.5 text-sm leading-relaxed whitespace-pre-line text-slate-600">
                                    Ao escolher o curso pretendido, verá aqui o resumo imediato da sua candidatura.
                                </p>
                            </div>
                            <dl class="mt-4 grid grid-cols-2 gap-3 rounded-2xl bg-slate-50 p-4">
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

                    <div class="rounded-3xl border border-slate-800 bg-slate-950 p-6 text-white shadow-sm">
                        <div class="flex items-start justify-between gap-3 border-b border-white/10 pb-4">
                            <div>
                                <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Catálogo Formativo</p>
                                <h3 class="mt-1 text-lg font-bold tracking-tight text-white">Descrição dos Cursos</h3>
                            </div>
                            <span class="shrink-0 rounded-full border border-white/10 bg-white/10 px-2.5 py-1 text-xs font-semibold text-slate-200">
                                {{ $courses->count() }} {{ $courses->count() === 1 ? 'curso' : 'cursos' }}
                            </span>
                        </div>

                        @if ($courses->isNotEmpty())
                            <ul class="site-dark-scroll mt-4 max-h-104 space-y-3 overflow-y-auto pr-1">
                                @foreach ($courses as $course)
                                    @php
                                        $isCourseSelected = $activeCourseId === (string) $course->id;
                                    @endphp
                                    <li>
                                        <button
                                            type="button"
                                            data-select-course-option="{{ $course->id }}"
                                            aria-pressed="{{ $isCourseSelected ? 'true' : 'false' }}"
                                            class="group block w-full rounded-2xl border p-4 text-left transition {{ $isCourseSelected ? 'border-white/40 bg-white/10 shadow-xs' : 'border-white/10 bg-white/[0.04] hover:border-white/25 hover:bg-white/[0.08]' }}"
                                        >
                                            <div class="flex items-start justify-between gap-3">
                                                <h4 class="text-sm font-semibold leading-snug text-white transition group-hover:text-slate-100">
                                                    {{ $course->name }}
                                                </h4>
                                                <span class="shrink-0 rounded-lg bg-white/10 px-2 py-0.5 text-[11px] font-semibold text-slate-200">
                                                    {{ $course->shortDuration() }}
                                                </span>
                                            </div>
                                            <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-slate-300">
                                                {{ $course->description ?: 'Formação profissional prática orientada para o mercado de trabalho.' }}
                                            </p>
                                            <div class="mt-3 flex items-center justify-between gap-2 text-[11px]">
                                                <span class="rounded-md bg-white/8 px-2 py-0.5 font-medium text-slate-300">
                                                    {{ $course->areaLabel() }}
                                                </span>
                                                <span class="font-semibold text-slate-300 transition group-hover:text-white">
                                                    Seleccionar curso &rarr;
                                                </span>
                                            </div>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-4 rounded-2xl border border-white/10 bg-white/[0.04] p-4 text-xs leading-relaxed text-slate-300">
                                De momento não existem cursos activos disponíveis para inscrição.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Lista de cursos em JSON (com o campo `image`) consumida por `resources/js/site.js` para a pré-visualização dinâmica --}}
    <script id="site-courses-data" type="application/json">@json($coursesPayload)</script>
@endsection
