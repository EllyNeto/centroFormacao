{{-- Página de Contactos do Site (site/contact/index.blade.php) --}}
@extends('site.layout.main')

@section('title', 'Contactos | Centro de Formação')

@section('content')
    @php
        $contactEmail = config('mail.contact_address') ?: config('mail.from.address', 'secretaria@academia.ao');
    @endphp
    <div class="page-title-wrapp">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h1 class="page-title-01">Contactos</h1>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <ul class="breadcrumbs">
                        <li class="active">
                            <a href="{{ route('site.home') }}">Início</a>
                        </li>
                        <li>Contactos</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="content-box-01 padding-top-33 padding-bottom-55">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="site-map-placeholder">
                        <h3>Atendimento Digital &amp; Presencial</h3>
                        <p>Envie a sua questão através do formulário abaixo ou faça a sua pré-inscrição online sem precisar de deslocar-se ao centro.</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12">
                    <h3 class="title-02">
                        Fale <span>Connosco</span>
                    </h3>
                </div>
            </div>

            <div class="row">
                <div class="col-sm-6 col-md-6 col-lg-6">
                    <div class="contact-box">
                        <p>
                            A nossa secretaria está disponível para esclarecer dúvidas sobre cursos, propinas, horários
                            de turmas e processos de matrícula. Respondemos com brevidade por email ou telefone.
                        </p>
                        <ul class="contact-box__list">
                            <li>
                                <span>Endereço:</span> Luanda, Angola — Secretaria do Centro de Formação
                            </li>
                            <li>
                                <span>Email:</span>
                                <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                            </li>
                            <li>
                                <span>Telefones:</span>
                                <div class="contact-box__phones-box">
                                    <p>+244 923 000 000</p>
                                    <p>+244 924 000 000</p>
                                </div>
                            </li>
                            <li>
                                <span>Horário:</span> Segunda a Sexta-feira, das 08:00 às 17:00
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="col-sm-6 col-md-6 col-lg-6">
                    <div class="reply-form">
                        @if (session('success'))
                            <div class="site-alert site-alert--success">
                                {{ session('success') }}
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="site-alert site-alert--error">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="site-alert site-alert--error">
                                <strong>Verifique os campos do formulário:</strong>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('site.contact.send') }}" method="POST" novalidate class="reply-form__form">
                            @csrf
                            <div class="site-form-group">
                                <label for="contact_name" class="site-form-label">Nome Completo <span class="required">*</span></label>
                                <input
                                    id="contact_name"
                                    class="site-form-control @error('name') is-invalid @enderror"
                                    type="text"
                                    name="name"
                                    value="{{ old('name') }}"
                                    placeholder="O seu nome completo"
                                    required
                                >
                                @error('name')
                                    <span class="site-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="site-form-group">
                                        <label for="contact_email" class="site-form-label">Email <span class="required">*</span></label>
                                        <input
                                            id="contact_email"
                                            class="site-form-control @error('email') is-invalid @enderror"
                                            type="email"
                                            name="email"
                                            value="{{ old('email') }}"
                                            placeholder="seu.email@exemplo.com"
                                            required
                                        >
                                        @error('email')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="site-form-group">
                                        <label for="contact_phone" class="site-form-label">Telefone</label>
                                        <input
                                            id="contact_phone"
                                            class="site-form-control @error('phone') is-invalid @enderror"
                                            type="text"
                                            name="phone"
                                            value="{{ old('phone') }}"
                                            placeholder="Ex.: 923123456"
                                        >
                                        @error('phone')
                                            <span class="site-field-error">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="site-form-group">
                                <label for="contact_subject" class="site-form-label">Assunto <span class="required">*</span></label>
                                <input
                                    id="contact_subject"
                                    class="site-form-control @error('subject') is-invalid @enderror"
                                    type="text"
                                    name="subject"
                                    value="{{ old('subject') }}"
                                    placeholder="Ex.: Informações sobre horários e propinas"
                                    required
                                >
                                @error('subject')
                                    <span class="site-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="site-form-group">
                                <label for="contact_message" class="site-form-label">Mensagem <span class="required">*</span></label>
                                <textarea
                                    id="contact_message"
                                    class="site-form-control @error('message') is-invalid @enderror"
                                    name="message"
                                    rows="5"
                                    placeholder="Escreva aqui a sua mensagem..."
                                    required
                                >{{ old('message') }}</textarea>
                                @error('message')
                                    <span class="site-field-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div>
                                <button class="btn-01" type="submit">Enviar Mensagem</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
