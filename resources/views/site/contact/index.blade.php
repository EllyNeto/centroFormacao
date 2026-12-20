{{-- Página de Contactos do Site (site/contact/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Contactos | Centro de Formação')

@section('content')
    @php
        $contactEmail = config('mail.contact_address') ?: config('mail.from.address', 'secretaria@academia.ao');
    @endphp

    <section class="border-b border-slate-200/80 bg-slate-50/70 py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('site.home') }}" class="hover:text-brand-600">Início</a>
                <span class="mx-2">/</span>
                <span class="text-slate-900">Contactos</span>
            </nav>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Fale Connosco</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600 sm:text-base">
                A nossa secretaria está disponível para esclarecer dúvidas sobre cursos, propinas, horários e matrículas.
            </p>
        </div>
    </section>

    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-5">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6">
                        <h2 class="text-base font-bold text-slate-950">Informações da Secretaria</h2>
                        <ul class="mt-4 space-y-3 text-sm text-slate-600">
                            <li><strong class="text-slate-900">Endereço:</strong> Luanda, Angola — Secretaria do Centro de Formação</li>
                            <li><strong class="text-slate-900">Email:</strong> <a href="mailto:{{ $contactEmail }}" class="font-medium text-brand-600 hover:underline">{{ $contactEmail }}</a></li>
                            <li><strong class="text-slate-900">Telefones:</strong> +244 923 000 000 / +244 924 000 000</li>
                            <li><strong class="text-slate-900">Horário:</strong> Segunda a Sexta-feira, das 08:00 às 17:00</li>
                        </ul>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        @if (session('success'))
                            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
                                {{ session('success') }}
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                                <p class="font-semibold">Verifique os campos do formulário:</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('site.contact.send') }}" method="POST" class="space-y-4" novalidate>
                            @csrf
                            <div>
                                <label for="contact_name" class="block text-sm font-semibold text-slate-900">Nome Completo <span class="text-red-600">*</span></label>
                                <input id="contact_name" name="name" type="text" value="{{ old('name') }}" placeholder="O seu nome completo" required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                @error('name') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="contact_email" class="block text-sm font-semibold text-slate-900">Email <span class="text-red-600">*</span></label>
                                    <input id="contact_email" name="email" type="email" value="{{ old('email') }}" placeholder="seu.email@exemplo.com" required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                    @error('email') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="contact_phone" class="block text-sm font-semibold text-slate-900">Telefone</label>
                                    <input id="contact_phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="Ex.: 923123456" class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                    @error('phone') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label for="contact_subject" class="block text-sm font-semibold text-slate-900">Assunto <span class="text-red-600">*</span></label>
                                <input id="contact_subject" name="subject" type="text" value="{{ old('subject') }}" placeholder="Ex.: Informações sobre horários e propinas" required class="mt-1.5 h-11.5 w-full rounded-xl border border-slate-300 px-4 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">
                                @error('subject') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="contact_message" class="block text-sm font-semibold text-slate-900">Mensagem <span class="text-red-600">*</span></label>
                                <textarea id="contact_message" name="message" rows="5" placeholder="Escreva aqui a sua mensagem..." required class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-900 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none">{{ old('message') }}</textarea>
                                @error('message') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <button type="submit" class="inline-flex h-11.5 items-center justify-center rounded-xl bg-brand-600 px-6 text-sm font-semibold text-white transition hover:bg-brand-700">
                                Enviar Mensagem
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
