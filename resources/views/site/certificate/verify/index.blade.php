{{-- Página Pública de Verificação / Comprovação de Certificado via QR Code (site/certificate/verify/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Verificação de Certificado | Centro de Formação')
@section('meta_description', 'Comprove a autenticidade de um certificado emitido pelo Centro de Formação Profissional através do código QR oficial.')

@section('content')
    {{-- Cabeçalho e Navegação (Breadcrumb) --}}
    <section class="border-b border-slate-200/80 bg-slate-50/70 py-10 sm:py-12">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('site.home') }}" class="hover:text-brand-600">Início</a>
                <span class="mx-2">/</span>
                <a href="{{ route('site.graduates.index') }}" class="hover:text-brand-600">Finalistas</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900">Verificação de Certificado</span>
            </nav>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Verificação de Autenticidade</h1>
            <p class="mt-2 text-sm text-slate-600 sm:text-base">
                Consulta pública oficial de validação de certificados emitidos pelo {{ $institutionName }}.
            </p>
        </div>
    </section>

    {{-- Resultado da Verificação de Autenticidade --}}
    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if ($isAuthentic && $graduate)
                {{-- Estado Válido: Certificado Autêntico Emitido pelo Centro de Formação --}}
                <div class="overflow-hidden rounded-3xl border border-emerald-200 bg-white shadow-sm">
                    <div class="border-b border-emerald-200 bg-emerald-50/80 p-6 sm:p-8">
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                </svg>
                            </span>
                            <div>
                                <span class="inline-flex rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-semibold text-emerald-800">
                                    Certificado Autêntico e Válido
                                </span>
                                <h2 class="mt-1 text-xl font-bold text-emerald-950 sm:text-2xl">
                                    Emitido oficialmente pelo {{ $institutionName }}
                                </h2>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 sm:p-8">
                        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <dt class="text-xs font-medium text-slate-500">Finalista</dt>
                                <dd class="mt-1 text-base font-bold text-slate-950">{{ $graduate->enrollment->name ?? 'N/A' }}</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <dt class="text-xs font-medium text-slate-500">Nº do Certificado</dt>
                                <dd class="mt-1 font-mono text-base font-bold text-slate-950">{{ $graduate->certificateCode() }}</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <dt class="text-xs font-medium text-slate-500">Curso Concluído</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-950">{{ $course->name ?? 'N/A' }}</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <dt class="text-xs font-medium text-slate-500">Carga Horária</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-950">{{ $course ? $course->formattedDuration(true) : '—' }}</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <dt class="text-xs font-medium text-slate-500">Turma / Ano Lectivo</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-950">{{ $graduate->room->name ?? '—' }} ({{ $graduate->academic_year }})</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <dt class="text-xs font-medium text-slate-500">Nº de Estudante</dt>
                                <dd class="mt-1 font-mono text-sm font-semibold text-slate-950">{{ $graduate->student_number ?: $graduate->formattedCode() }}</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <dt class="text-xs font-medium text-slate-500">Data de Conclusão</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-950">{{ $graduate->certificateCompletionDate()->format('d/m/Y') }}</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                                <dt class="text-xs font-medium text-slate-500">Assinatura Digital Validada</dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-950">
                                    {{ $directorName }} — {{ $directorTitle }}
                                    <span class="mt-0.5 block font-mono text-xs text-emerald-700">{{ $graduate->formattedCertificateHash() }}</span>
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-6">
                            <a
                                href="{{ route('site.graduates.index') }}"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                            >
                                <span>Nova Pesquisa</span>
                            </a>
                            <a
                                href="{{ route('site.certificates.print', ['code' => $graduate->certificateCode(), 'hash' => $graduate->certificateVerificationHash()]) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700"
                            >
                                <span>Visualizar / Imprimir Certificado</span>
                            </a>
                        </div>
                    </div>
                </div>
            @else
                {{-- Estado Inválido: Código Inexistente ou Assinatura Digital Adulterada --}}
                <div class="overflow-hidden rounded-3xl border border-red-200 bg-white shadow-sm">
                    <div class="border-b border-red-200 bg-red-50/80 p-6 sm:p-8">
                        <div class="flex flex-wrap items-center gap-4">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-red-600 text-white shadow-sm">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="15" y1="9" x2="9" y2="15"></line>
                                    <line x1="9" y1="9" x2="15" y2="15"></line>
                                </svg>
                            </span>
                            <div>
                                <span class="inline-flex rounded-full bg-red-100 px-3 py-0.5 text-xs font-semibold text-red-800">
                                    Certificado Não Verificado
                                </span>
                                <h2 class="mt-1 text-xl font-bold text-red-950 sm:text-2xl">
                                    Não foi possível comprovar a autenticidade deste certificado
                                </h2>
                            </div>
                        </div>
                    </div>

                    <div class="p-6 sm:p-8">
                        <p class="text-sm leading-relaxed text-slate-700">
                            O código <strong class="font-mono text-slate-950">{{ $checkedCode ?: '—' }}</strong> não corresponde a um certificado válido emitido pelo <strong>{{ $institutionName }}</strong> ou a assinatura de verificação está incompleta/adulterada.
                        </p>
                        <div class="mt-6">
                            <a
                                href="{{ route('site.graduates.index') }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700"
                            >
                                <span>Voltar à Pesquisa de Finalistas</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
