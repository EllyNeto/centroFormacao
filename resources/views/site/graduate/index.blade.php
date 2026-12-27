{{-- Página Pública de Pesquisa de Finalistas e Emissão de Certificados (site/graduate/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Pesquisa de Finalistas e Certificados | Centro de Formação')
@section('meta_description', 'Pesquise os finalistas do Centro de Formação Profissional e imprima o certificado oficial com código QR de verificação e assinatura digital do Director.')

@section('content')
    @php
        $queryValue = old('query', $initialQuery ?? '');
        $serverResults = session('graduate_results', []);
    @endphp

    <section class="border-b border-slate-200/80 bg-slate-50/70 py-10 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('site.home') }}" class="hover:text-brand-600">Início</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900">Finalistas e Certificados</span>
            </nav>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Pesquisa de Finalistas</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600 sm:text-base">
                Pesquise o seu registo de conclusão de curso e imprima o seu certificado oficial com código QR de comprovação e assinatura digital do Director.
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                {{-- Coluna Principal: Formulário de Pesquisa e Resultados --}}
                <div class="space-y-6 lg:col-span-8">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Emissão de Certificado</p>
                        <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">Pesquisar Finalista</h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Introduza o seu <strong class="font-semibold text-slate-900">nome</strong>,
                            <strong class="font-semibold text-slate-900">nº de estudante</strong> (ex.: EST-2026-0001),
                            <strong class="font-semibold text-slate-900">código do certificado</strong> (ex.: CERT-2026-123456)
                            ou o <strong class="font-semibold text-slate-900">número do documento de identificação</strong>.
                        </p>

                        <form
                            action="{{ route('site.graduates.lookup') }}"
                            method="POST"
                            data-graduate-lookup-form
                            data-graduate-lookup-url="{{ route('site.graduates.lookup') }}"
                            class="mt-6 flex flex-col gap-3 sm:flex-row"
                            novalidate
                        >
                            @csrf
                            <div class="flex-1">
                                <label for="graduate_query" class="sr-only">Nome do Finalista, Nº de Estudante, Código ou Documento</label>
                                <input
                                    type="text"
                                    id="graduate_query"
                                    name="query"
                                    value="{{ $queryValue }}"
                                    placeholder="Digite o nome, nº de estudante, BI ou código do certificado..."
                                    required
                                    class="h-12 w-full rounded-xl border {{ $errors->has('query') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-4 focus:outline-none"
                                >
                            </div>
                            <button
                                type="submit"
                                data-graduate-submit
                                class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-600 px-7 text-sm font-semibold text-white shadow-sm shadow-brand-600/20 transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <path d="m21 21-4.3-4.3"></path>
                                </svg>
                                <span>Pesquisar</span>
                            </button>
                        </form>

                        {{-- Alertas de Resultado (servidor + dinâmicos via JS) --}}
                        <div class="mt-6 space-y-3">
                            <div data-graduate-server-alerts class="space-y-3">
                                <x-site-alert type="success" title="Pesquisa concluída" :message="session('success')" />
                                <x-site-alert type="warning" title="Atenção" :message="session('warning')" />
                                <x-site-alert type="error" title="Nenhum finalista encontrado" :message="session('error')" />
                                <x-site-alert type="error" title="Verifique os dados informados:" :errors="$errors" />
                            </div>

                            <div data-graduate-alert class="hidden"></div>
                        </div>

                        {{-- Resultados da Pesquisa de Finalistas --}}
                        <div data-graduate-results class="{{ empty($serverResults) ? 'hidden' : 'mt-6 space-y-4' }}">
                            @foreach ($serverResults as $item)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 text-slate-900">
                                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3.5">
                                        <div>
                                            <p class="font-mono text-xs font-semibold tracking-wider text-brand-600 uppercase">
                                                {{ $item['certificate_code'] }} &bull; {{ $item['student_number'] }}
                                            </p>
                                            <h3 class="mt-0.5 text-base font-bold text-slate-950">{{ $item['name'] }}</h3>
                                        </div>
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">
                                            Finalista Aprovado
                                        </span>
                                    </div>

                                    <dl class="mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-4">
                                        <div class="rounded-xl border border-slate-200/80 bg-white p-3">
                                            <dt class="text-slate-500">Curso Concluído</dt>
                                            <dd class="mt-1 font-semibold text-slate-950">{{ $item['course_name'] }}</dd>
                                        </div>
                                        <div class="rounded-xl border border-slate-200/80 bg-white p-3">
                                            <dt class="text-slate-500">Carga Horária</dt>
                                            <dd class="mt-1 font-semibold text-slate-950">{{ $item['course_duration_label'] }}</dd>
                                        </div>
                                        <div class="rounded-xl border border-slate-200/80 bg-white p-3">
                                            <dt class="text-slate-500">Turma</dt>
                                            <dd class="mt-1 font-semibold text-slate-950">{{ $item['room_name'] }}</dd>
                                        </div>
                                        <div class="rounded-xl border border-slate-200/80 bg-white p-3">
                                            <dt class="text-slate-500">Conclusão</dt>
                                            <dd class="mt-1 font-semibold text-slate-950">{{ $item['completed_at'] }}</dd>
                                        </div>
                                    </dl>

                                    <div class="mt-4 flex flex-wrap items-center justify-end gap-2.5">
                                        <a
                                            href="{{ $item['verify_url'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"
                                        >
                                            <span>Verificar Autenticidade</span>
                                        </a>
                                        <a
                                            href="{{ $item['print_url'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                                <rect width="12" height="8" x="6" y="14"></rect>
                                            </svg>
                                            <span>Imprimir Certificado</span>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Coluna Lateral: Informações sobre Autenticidade e QR Code --}}
                <div class="space-y-6 lg:col-span-4">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-bold text-slate-950">Garantia de Autenticidade</h2>
                        <ul class="mt-4 space-y-3 text-xs leading-relaxed text-slate-600">
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-bold text-emerald-800">1</span>
                                <span>Apenas formandos com matrícula confirmada em turmas <strong>concluídas</strong> constam na lista de finalistas.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-bold text-emerald-800">2</span>
                                <span>Cada certificado inclui um <strong>código QR exclusivo</strong> que permite comprovar imediatamente que foi emitido pelo Centro de Formação.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-bold text-emerald-800">3</span>
                                <span>O documento contém a <strong>aba de assinatura digital do Director</strong> com código de validação criptográfica.</span>
                            </li>
                        </ul>

                        <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Finalistas Certificados</p>
                            <p class="mt-1 text-2xl font-bold text-slate-950">{{ $totalGraduates }}</p>
                            <p class="mt-1 text-xs text-slate-500">Registos disponíveis para emissão imediata.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
