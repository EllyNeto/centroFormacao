{{-- Página da Equipa de Formadores (site/teacher/list/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Equipa de Formadores | Centro de Formação')

@section('content')
    <section class="border-b border-slate-200/80 bg-slate-50/70 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('site.home') }}" class="hover:text-brand-600">Início</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900">Formadores</span>
            </nav>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Equipa de Formadores</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600 sm:text-base">
                Conheça os profissionais experientes responsáveis pelo acompanhamento prático das nossas turmas.
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($teachers->isNotEmpty())
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($teachers as $teacher)
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                            <div class="flex items-center gap-4">
                                {{-- Fotografia carregada em `storage/app/public/teachers/` e servida pela ligação simbólica `public/storage`; sem foto, mostra as iniciais --}}
                                @if ($teacher->image)
                                    <img src="{{ asset('storage/'.$teacher->image) }}" alt="{{ $teacher->name }}" class="size-14 rounded-2xl object-cover">
                                @else
                                    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-lg font-bold text-brand-700">
                                        {{ mb_strtoupper(mb_substr($teacher->name, 0, 2)) }}
                                    </span>
                                @endif
                                <div>
                                    <h2 class="text-base font-bold text-slate-950">{{ $teacher->name }}</h2>
                                    <p class="text-xs font-semibold text-brand-600">{{ implode(' • ', $teacher->specializations()) ?: 'Formador Profissional' }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center">
                    <h2 class="text-base font-semibold text-slate-950">Corpo docente em actualização</h2>
                    <p class="mt-1 text-sm text-slate-600">Em breve apresentaremos todos os nossos formadores nesta página.</p>
                    <a href="{{ route('site.home') }}#cursos" class="mt-4 inline-flex items-center rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                        Explorar Cursos
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
