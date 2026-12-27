{{-- Página Dedicada de Consulta do Estado da Inscrição (site/consult/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Consultar Inscrição | Centro de Formação')
@section('meta_description', 'Consulte o estado actual da sua inscrição através do código oficial (INS-XXXX) ou do número do documento de identificação.')

@section('content')
    @php
        $queryValue = old('query', $initialQuery ?? '');
        $serverResults = session('consult_results', []);
        $statusBadgeClass = static fn (string $status): string => match ($status) {
            'Matriculado', 'Pago' => 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-200',
            'Lista de Espera', 'Pendente' => 'bg-amber-100 text-amber-800 ring-1 ring-amber-200',
            'Cancelado' => 'bg-red-100 text-red-800 ring-1 ring-red-200',
            default => 'bg-zinc-100 text-zinc-800 ring-1 ring-zinc-200',
        };
    @endphp

    <section class="border-b border-slate-200/80 bg-slate-50/70 py-10 sm:py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('site.home') }}" class="hover:text-brand-600">Início</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900">Consultar Inscrição</span>
            </nav>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Consultar Inscrição</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600 sm:text-base">
                Acompanhe em tempo real o estado da sua candidatura usando o código oficial recebido no recibo/email ou o número do documento de identificação.
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                {{-- Coluna Principal: Formulário, Alertas e Resultados --}}
                <div class="space-y-6 lg:col-span-8">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        <p class="text-xs font-semibold tracking-wider text-brand-600 uppercase">Acompanhamento Online</p>
                        <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">Pesquisar Candidatura</h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Introduza o código oficial da inscrição (ex.: <strong class="font-semibold text-slate-900">INS-0001</strong>) ou o número do documento de identificação (ex.: <strong class="font-semibold text-slate-900">007654321LA045</strong> ou <strong class="font-semibold text-slate-900">N1234567</strong>).
                        </p>

                        {{-- Alerta Informativo 
                        <div class="mt-5">
                            <x-site-alert
                                type="info"
                                title="Como consultar"
                                message="A consulta pelo código mostra a inscrição exacta. A consulta pelo número do BI apresenta até às 5 candidaturas mais recentes associadas ao seu documento."
                                :dismissible="false"
                            />
                        </div>--}}

                        <form
                            action="{{ route('site.enrollment.lookup') }}"
                            method="POST"
                            data-lookup-form
                            data-lookup-url="{{ route('site.enrollment.lookup') }}"
                            class="mt-6 flex flex-col gap-3 sm:flex-row"
                            novalidate
                        >
                            @csrf
                            <div class="flex-1">
                                <label for="lookup_query" class="sr-only">Código da Inscrição ou Número do Documento</label>
                                <input
                                    type="text"
                                    id="lookup_query"
                                    name="query"
                                    value="{{ $queryValue }}"
                                    data-uppercase-input
                                    placeholder="Digite o código (ex.: INS-0001) ou o número do documento"
                                    required
                                    class="h-12 w-full rounded-xl border {{ $errors->has('query') ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600/15' }} bg-white px-4 text-sm text-slate-900 uppercase placeholder:normal-case placeholder:text-slate-400 focus:ring-4 focus:outline-none"
                                >
                            </div>
                            <button
                                type="submit"
                                data-lookup-submit
                                class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-600 px-7 text-sm font-semibold text-white shadow-sm shadow-brand-600/20 transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <path d="m21 21-4.3-4.3"></path>
                                </svg>
                                <span>Consultar</span>
                            </button>
                        </form>

                        {{-- Alertas de Resultado da Consulta (sessão / validação do servidor + dinâmicos via JS) --}}
                        <div class="mt-6 space-y-3">
                            <div data-lookup-server-alerts class="space-y-3">
                                <x-site-alert type="success" title="Consulta concluída" :message="session('success')" />
                                <x-site-alert type="warning" title="Atenção" :message="session('warning')" />
                                <x-site-alert type="error" title="Nenhuma inscrição encontrada" :message="session('error')" />
                                <x-site-alert type="error" title="Verifique os dados informados:" :errors="$errors" />
                            </div>

                            <div data-lookup-alert class="hidden"></div>
                        </div>

                        {{-- Resultados da Consulta (renderizados via JS ou via sessão em fallback sem JS) --}}
                        <div data-lookup-results class="{{ empty($serverResults) ? 'hidden' : 'mt-6 space-y-4' }}">
                            @foreach ($serverResults as $item)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 text-slate-900">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3.5">
                                        <div>
                                            <p class="font-mono text-xs font-semibold tracking-wider text-brand-600 uppercase">{{ $item['code'] }}</p>
                                            <h3 class="mt-0.5 text-base font-bold text-slate-950">{{ $item['name'] }}</h3>
                                        </div>
                                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadgeClass($item['status']) }}">
                                            Estado: {{ $item['status'] }}
                                        </span>
                                    </div>

                                    <dl class="mt-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-4">
                                        <div class="rounded-xl border border-slate-200/80 bg-white p-3">
                                            <dt class="text-slate-500">Curso</dt>
                                            <dd class="mt-1 font-semibold text-slate-950">{{ $item['course_name'] }}</dd>
                                        </div>
                                        <div class="rounded-xl border border-slate-200/80 bg-white p-3">
                                            <dt class="text-slate-500">Carga Horária</dt>
                                            <dd class="mt-1 font-semibold text-slate-950">{{ $item['course_duration_label'] ?? ($item['course_duration'].' Semanas') }}</dd>
                                        </div>
                                        <div class="rounded-xl border border-slate-200/80 bg-white p-3">
                                            <dt class="text-slate-500">Turno Preferencial</dt>
                                            <dd class="mt-1 font-semibold text-slate-950">{{ $item['shift'] }}</dd>
                                        </div>
                                        <div class="rounded-xl border border-slate-200/80 bg-white p-3">
                                            <dt class="text-slate-500">Data de Submissão</dt>
                                            <dd class="mt-1 font-semibold text-slate-950">{{ $item['submitted_at'] }}</dd>
                                        </div>
                                    </dl>

                                    <p class="mt-4 rounded-xl bg-white p-3.5 text-xs leading-relaxed text-slate-700 ring-1 ring-slate-200/80">
                                        {{ $item['next_step'] }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Coluna Lateral: Legenda dos Estados e Atalho para Nova Inscrição --}}
                <div class="space-y-6 lg:col-span-4">
                    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-bold text-slate-950">Significado dos Estados</h2>
                        <ul class="mt-4 space-y-3 text-xs leading-relaxed text-slate-600">
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex shrink-0 rounded-full bg-amber-100 px-2.5 py-0.5 font-semibold text-amber-800">Pendente</span>
                                <span>Candidatura recebida; aguarda validação e confirmação na secretaria.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex shrink-0 rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-800">Pago</span>
                                <span>Inscrição validada financeiramente; aguarda confirmação final da matrícula.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex shrink-0 rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-800">Matriculado</span>
                                <span>Matrícula confirmada e vaga garantida na turma.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex shrink-0 rounded-full bg-amber-100 px-2.5 py-0.5 font-semibold text-amber-800">Lista de Espera</span>
                                <span>Candidatura em espera prioritária por disponibilidade de vaga.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex shrink-0 rounded-full bg-red-100 px-2.5 py-0.5 font-semibold text-red-800">Cancelado</span>
                                <span>Inscrição encerrada; pode submeter uma nova candidatura quando desejar.</span>
                            </li>
                        </ul>
                    </div>

                    {{--<div class="rounded-3xl bg-slate-950 p-6 text-white">
                        <p class="text-xs font-semibold tracking-wider text-brand-400 uppercase">Nova Candidatura</p>
                        <h2 class="mt-1.5 text-lg font-bold">Ainda não fez a sua inscrição?</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-300">
                            Escolha o curso pretendido e submeta a sua candidatura online em poucos minutos para receber o recibo oficial.
                        </p>
                        <a
                            href="{{ route('site.enrollment.create') }}"
                            class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-500"
                        >
                            <span>Fazer Inscrição Online</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14"></path>
                                <path d="m12 5 7 7-7 7"></path>
                            </svg>
                        </a>
                    </div>
                </div>--}}
            </div>
        </div>
    </section>
@endsection
