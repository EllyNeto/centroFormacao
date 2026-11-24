{{--
    Vista: Solicitar Acesso ao Administrador (auth/request-access.blade.php)
    Design System Academia SaaS — Sem CSS/JS inline.
--}}
@extends('layout.auth')

@section('title', 'Solicitar Acesso — Academia')

@section('content')
<div>
    <h2 class="cf-auth-heading">Solicitar acesso</h2>
    <p class="cf-auth-desc">Informe o seu email para que o administrador autorize a sua conta.</p>

    @if (session('status'))
        <div class="cf-auth-alert cf-auth-alert-success" role="status">
            <i class="fa fa-check-circle" aria-hidden="true"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="cf-auth-alert cf-auth-alert-error" role="alert">
            <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route('access-request.store') }}" method="POST" data-auth-form="1" novalidate>
        @csrf

        <div class="cf-field">
            <label for="name" class="cf-field-label">Nome completo</label>
            <div class="cf-input-wrap">
                <i class="fa fa-user cf-input-icon" aria-hidden="true"></i>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="cf-auth-input @error('name') is-invalid @enderror"
                    value="{{ old('name') }}"
                    placeholder="Ex: Maria de Castro"
                    autocomplete="name"
                    autofocus
                    required
                    minlength="3"
                    maxlength="120"
                >
            </div>
            @error('name')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="cf-field">
            <label for="email" class="cf-field-label">Email</label>
            <div class="cf-input-wrap">
                <i class="fa fa-envelope cf-input-icon" aria-hidden="true"></i>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="cf-auth-input @error('email') is-invalid @enderror"
                    value="{{ old('email') }}"
                    placeholder="nome@academia.ao"
                    autocomplete="email"
                    required
                >
            </div>
            @error('email')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="cf-field">
            <label for="department_or_role" class="cf-field-label">Função / Área <span class="cf-optional-tag">(opcional)</span></label>
            <div class="cf-input-wrap">
                <i class="fa fa-briefcase cf-input-icon" aria-hidden="true"></i>
                <input
                    type="text"
                    id="department_or_role"
                    name="department_or_role"
                    class="cf-auth-input @error('department_or_role') is-invalid @enderror"
                    value="{{ old('department_or_role') }}"
                    placeholder="Ex: Secretaria, Tesouraria, Coordenação"
                    maxlength="100"
                >
            </div>
            @error('department_or_role')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="cf-field">
            <label for="message" class="cf-field-label">Observação <span class="cf-optional-tag">(opcional)</span></label>
            <textarea
                id="message"
                name="message"
                rows="3"
                class="cf-auth-input cf-auth-textarea @error('message') is-invalid @enderror"
                placeholder="Breve descrição do motivo do acesso..."
                maxlength="500"
            >{{ old('message') }}</textarea>
            @error('message')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="cf-auth-submit" data-loading-text="A enviar pedido...">
            <span>Enviar Solicitação</span>
            <i class="fa fa-paper-plane" aria-hidden="true"></i>
        </button>
    </form>

    <div class="cf-auth-back-wrap">
        <a href="{{ route('login') }}" class="cf-auth-back-link">
            <i class="fa fa-arrow-left" aria-hidden="true"></i>
            <span>Voltar ao login</span>
        </a>
    </div>
</div>
@endsection
