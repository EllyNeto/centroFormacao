{{-- Página Sobre Nós (site/about/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Sobre Nós | Centro de Formação')

@section('content')
    <section class="border-b border-slate-200/80 bg-slate-50/70 py-12 sm:py-16">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('site.home') }}" class="hover:text-brand-600">Início</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900">Sobre Nós</span>
            </nav>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Sobre Nós</h1>
            <p class="mt-3 max-w-2xl text-base leading-relaxed text-slate-600">
                O nosso Centro de Formação dedica-se à capacitação técnica e profissional de jovens e adultos, oferecendo cursos práticos alinhados às exigências reais do mercado e um processo de inscrição 100% online.
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center">
                    <dd class="text-4xl font-bold text-brand-600">{{ $stats['courses'] }}</dd>
                    <dt class="mt-2 text-sm font-semibold text-slate-900">Cursos Activos</dt>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center">
                    <dd class="text-4xl font-bold text-slate-950">{{ $stats['enrollments'] }}</dd>
                    <dt class="mt-2 text-sm font-semibold text-slate-900">Inscrições Registadas</dt>
                </div>
            </dl>

            <div class="mt-10 rounded-3xl bg-slate-950 p-8 text-center text-white sm:p-12">
                <h2 class="text-2xl font-bold sm:text-3xl">Pronto para Começar?</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm text-slate-300">
                    Escolha o seu curso e faça a sua inscrição online em poucos minutos sem enfrentar filas presenciais.
                </p>
                <a href="{{ route('site.enrollment.create') }}" class="mt-6 inline-flex items-center rounded-xl bg-brand-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-brand-500">
                    Fazer Inscrição Agora
                </a>
            </div>
        </div>
    </section>
@endsection
