{{-- Rodapé Institucional do Site Público (site/layout/footer.blade.php) --}}
@php
    $contactEmail = config('mail.contact_address') ?: config('mail.from.address', 'secretaria@academia.ao');
@endphp

<footer class="site-no-print border-t border-slate-800 bg-slate-950 text-slate-300">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-12">
            {{-- Identidade --}}
            <div class="md:col-span-5">
                <a href="{{ route('site.home') }}" class="inline-flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-brand-600 text-white">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                        </svg>
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="text-base font-bold text-white">Academia</span>
                        <span class="text-xs font-medium text-slate-400">Centro de Formação Profissional MH,LDA</span>
                    </span>
                </a>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-slate-400">
                    Formação prática orientada para o mercado de trabalho, com inscrição 100% online e confirmação imediata por email.
                </p>
            </div>

            {{-- Navegação Rápida --}}
            <div class="md:col-span-3">
                <h3 class="text-xs font-semibold tracking-wider text-white uppercase">Links mais uteis</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li>
                        <a href="{{ route('site.home') }}#cursos" class="text-slate-400 transition hover:text-white">Cursos Disponíveis</a>
                    </li>
                    <li>
                        <a href="{{ route('site.enrollment.create') }}" class="text-slate-400 transition hover:text-white">Inscrição Online</a>
                    </li>
                    <li>
                        <a href="{{ route('site.consult.index') }}" class="text-slate-400 transition hover:text-white">Consultar Inscrição</a>
                    </li>
                    <li>
                        <a href="{{ route('site.graduates.index') }}" class="text-slate-400 transition hover:text-white">Finalistas e Certificados</a>
                    </li>
                </ul>
            </div>

            {{-- Contactos Directos --}}
            <div class="md:col-span-4">
                <h3 class="text-xs font-semibold tracking-wider text-white uppercase">Contactos</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-slate-400">
                    <li>Luanda, Angola — Secretaria do Centro de Formação</li>
                    <li>Segunda a Sexta-feira: 08:00 – 17:00</li>
                    <li>+244 923 000 000</li>
                    <li>
                        <a href="mailto:{{ $contactEmail }}" class="transition hover:text-white">{{ $contactEmail }}</a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-slate-800/80 pt-6 text-xs text-slate-500 sm:flex-row">
            <p>&copy; {{ date('Y') }} Centro de Formação. Todos os direitos reservados.</p>
            <div class="flex items-center gap-5">
                <a href="{{ route('site.enrollment.create') }}" class="transition hover:text-slate-300">Inscrição Online</a>
                <a href="{{ route('site.consult.index') }}" class="transition hover:text-slate-300">Consultar Inscrição</a>
                <a href="{{ route('site.graduates.index') }}" class="transition hover:text-slate-300">Finalistas</a>
            </div>
        </div>
    </div>
</footer>
