{{-- Formulário Dedicado de Inscrição Online (site/enrollment/create/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Inscrição Online | Centro de Formação')

@section('content')
    @php
        $activeCourseId = (string) old('course_id', $selectedCourseId ?? '');
        $activeShift = (string) old('shift', $selectedShift ?? 'Manhã');
        // Constrói o payload JSON dos cursos (incluindo o URL público da capa em `image`)
        // para actualizar a pré-visualização lateral em `resources/js/site.js` quando o curso muda.
        $coursesPayload = $courses->values()->map(function ($course): array {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'description' => $course->description ?: 'Curso de formação profissional orientado para a prática em sala equipada.',
                'duration' => (int) $course->duration,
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
                Preencha os seus dados abaixo para registar a sua candidatura sem filas presenciais e receber o código oficial no seu email.
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        @if ($errors->any())
                            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                                <p class="font-semibold">Por favor, corrija os seguintes erros antes de continuar:</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                                {{ session('error') }}
                            </div>
                        @endif

                        <form action="{{ route('site.enrollment.store') }}" method="POST" data-enrollment-form class="space-y-5" novalidate>
                            @csrf

                            <div>
                                <label for="name" class="block text-sm font-semibold text-slate-900">Nome Completo <span class="text-red-600">*</span></label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Ex.: Ana Maria dos Santos" required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                @error('name') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="number_of_identify" class="block text-sm font-semibold text-slate-900">Número do BI <span class="text-red-600">*</span></label>
                                    <input type="text" id="number_of_identify" name="number_of_identify" value="{{ old('number_of_identify') }}" placeholder="Ex.: 007654321LA045" data-uppercase-input required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-900 uppercase placeholder:normal-case focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                    <p class="mt-1 text-xs text-slate-500">Formato angolano (9 dígitos + 2 letras + 3 dígitos).</p>
                                    @error('number_of_identify') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="gender" class="block text-sm font-semibold text-slate-900">Género <span class="text-red-600">*</span></label>
                                    <select id="gender" name="gender" required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                        <option value="">Seleccione o género</option>
                                        @foreach ($genders as $gender)
                                            <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
                                        @endforeach
                                    </select>
                                    @error('gender') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="email" class="block text-sm font-semibold text-slate-900">Endereço de Email <span class="text-red-600">*</span></label>
                                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="seu.email@exemplo.com" required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                    @error('email') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="phone" class="block text-sm font-semibold text-slate-900">Telefone / WhatsApp <span class="text-red-600">*</span></label>
                                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="Ex.: 923123456" required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                    @error('phone') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label for="course_id" class="block text-sm font-semibold text-slate-900">Curso Pretendido <span class="text-red-600">*</span></label>
                                <select id="course_id" name="course_id" data-enrollment-course required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 bg-white px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                    <option value="">Seleccione um curso disponível</option>
                                    @foreach ($courses as $course)
                                        <option value="{{ $course->id }}" @selected($activeCourseId === (string) $course->id)>
                                            {{ $course->name }} ({{ $course->duration }} Horas)
                                        </option>
                                    @endforeach
                                </select>
                                @error('course_id') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <span class="block text-sm font-semibold text-slate-900">Turno Preferencial <span class="text-red-600">*</span></span>
                                <div class="mt-2 grid grid-cols-3 gap-3">
                                    @foreach ($shifts as $shiftOption)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="shift" value="{{ $shiftOption }}" data-enrollment-shift @checked($activeShift === $shiftOption) class="peer sr-only" required>
                                            <span class="flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-3 text-sm font-semibold text-slate-700 transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 hover:bg-slate-50">
                                                {{ $shiftOption }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('shift') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <button type="submit" data-submit-btn class="inline-flex h-12 w-full items-center justify-center rounded-xl bg-brand-600 px-6 text-sm font-semibold text-white transition hover:bg-brand-700">
                                Submeter Inscrição
                            </button>
                        </form>
                    </div>
                </div>

                <div class="space-y-6 lg:col-span-5">
                    <div data-enrollment-summary class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        {{-- Contentor inicialmente oculto; `site.js` injecta `course.image` em `data-summary-image` e mostra a capa assim que um curso é seleccionado --}}
                        <div data-summary-image-wrap class="hidden aspect-[16/9] w-full overflow-hidden bg-slate-100">
                            <img data-summary-image src="" alt="" class="size-full object-cover">
                        </div>
                        <div class="p-6">
                            <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Resumo </p>
                            <h3 data-summary-title class="mt-2 text-xl font-bold text-slate-950">Seleccione um curso</h3>
                            <p data-summary-description class="mt-2 text-sm text-slate-600">Ao seleccionar o curso, apresentamos o resumo imediato da sua candidatura.</p>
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
                </div>
            </div>
        </div>
    </section>

    {{-- Lista de cursos em JSON (com o campo `image`) consumida por `resources/js/site.js` para a pré-visualização dinâmica --}}
    <script id="site-courses-data" type="application/json">@json($coursesPayload)</script>
@endsection
