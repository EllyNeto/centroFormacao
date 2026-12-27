{{-- Comprovativo de Inscrição Submetida (site/enrollment/details/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Inscrição Confirmada | Centro de Formação')

@section('content')
    <section class="bg-slate-50/70 py-14 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            {{-- Alerta de confirmação exibido imediatamente após submeter a inscrição --}}
            @if (session('success'))
                <div class="site-no-print mb-6">
                    <x-site-alert
                        type="success"
                        title="Inscrição concluída com sucesso!"
                        :message="session('success')"
                    />
                </div>
            @endif

            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
                <div class="text-center">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </span>

                    <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">
                        Inscrição Recebida com Sucesso
                    </h1>
                    <p class="mt-2 text-sm text-slate-600">
                        Enviámos uma cópia do comprovativo para
                        <strong class="font-semibold text-slate-900">{{ $enrollment->email }}</strong>.
                    </p>

                    <div class="mt-6 inline-flex flex-col items-center rounded-2xl border border-dashed border-brand-300 bg-brand-50/70 px-8 py-4">
                        <span class="text-xs font-semibold tracking-wider text-brand-700 uppercase">Código Oficial da Inscrição</span>
                        <span class="mt-1 font-mono text-2xl font-bold tracking-wider text-brand-900 sm:text-3xl">
                            {{ $enrollment->formattedCode() }}
                        </span>
                    </div>
                </div>

                <dl class="mt-8 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-slate-50/50 text-sm">
                    <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-3">
                        <dt class="font-medium text-slate-500">Candidato</dt>
                        <dd class="font-semibold text-slate-950 sm:col-span-2">{{ $enrollment->name }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-3">
                        <dt class="font-medium text-slate-500">{{ $enrollment->documentTypeLabel() }}</dt>
                        <dd class="font-semibold text-slate-950 sm:col-span-2">{{ $enrollment->number_of_identify }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-3">
                        <dt class="font-medium text-slate-500">Email</dt>
                        <dd class="font-medium text-slate-900 sm:col-span-2">{{ $enrollment->email }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-3">
                        <dt class="font-medium text-slate-500">Telefone</dt>
                        <dd class="font-medium text-slate-900 sm:col-span-2">{{ $enrollment->phone }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-3">
                        <dt class="font-medium text-slate-500">Curso Seleccionado</dt>
                        <dd class="font-semibold text-slate-950 sm:col-span-2">{{ $enrollment->course->name ?? 'N/A' }}</dd>
                    </div>
                    @if ($enrollment->course?->duration)
                        <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-3">
                            <dt class="font-medium text-slate-500">Carga Horária</dt>
                            <dd class="font-medium text-slate-900 sm:col-span-2">{{ $enrollment->course->formattedDuration(true) }}</dd>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-3">
                        <dt class="font-medium text-slate-500">Turno Preferencial</dt>
                        <dd class="font-medium text-slate-900 sm:col-span-2">{{ $enrollment->shift }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 px-5 py-3.5 sm:grid-cols-3">
                        <dt class="font-medium text-slate-500">Estado Actual</dt>
                        <dd class="sm:col-span-2">
                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                {{ $enrollment->status }}
                            </span>
                        </dd>
                    </div>
                </dl>

                <p class="mt-6 rounded-xl bg-slate-100/80 p-4 text-xs leading-relaxed text-slate-600">
                    Guarde o código <strong class="text-slate-900">{{ $enrollment->formattedCode() }}</strong> para consultar o estado da sua candidatura na página de consulta ou apresentar na secretaria.
                </p>

                <div class="site-no-print mt-8 flex flex-wrap items-center justify-center gap-3">
                    <button
                        type="button"
                        data-print-trigger
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Imprimir Comprovativo
                    </button>
                    <a
                        href="{{ route('site.consult.index', ['query' => $enrollment->formattedCode()]) }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-5 py-2.5 text-sm font-semibold text-brand-700 transition hover:bg-brand-100"
                    >
                        Consultar Estado
                    </a>
                    <a
                        href="{{ route('site.home') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700"
                    >
                        Voltar ao Início
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
