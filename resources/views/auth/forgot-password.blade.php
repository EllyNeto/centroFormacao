{{--
    Vista: Recuperação de Palavra-passe (auth/forgot-password.blade.php)
    Visual limpo minimalista — Sem CSS/JS inline.
--}}
@extends('layout.auth')

@section('title', 'Recuperar Palavra-passe — Academia')

@section('content')
<div>
    {{-- Título e texto introdutório do ecrã de recuperação --}}
    <h1 class="cf-auth-title">Recuperar Palavra-passe</h1>
    <p class="cf-auth-subtitle">
        Indique o email da sua conta para receber o link de redefinição da palavra-passe.
    </p>

    {{-- Alerta de estado quando o link de recuperação é enviado com sucesso --}}
    @if (session('status'))
        <div class="cf-auth-alert cf-auth-alert-success" role="status">
            <i class="fa fa-check-circle" aria-hidden="true"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- Alerta de erro de validação ou falha no envio --}}
    @if ($errors->any())
        <div class="cf-auth-alert cf-auth-alert-error" role="alert">
            <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Formulário de pedido do link de recuperação --}}
    <form action="{{ route('password.email') }}" method="POST" data-auth-form="1" novalidate>
        @csrf

        <div class="cf-field">
            <label for="email" class="cf-field-label">Endereço de email</label>
            <input
                type="email"
                id="email"
                name="email"
                class="cf-auth-input @error('email') is-invalid @enderror"
                value="{{ old('email') }}"
                placeholder="nome@academia.ao"
                autocomplete="email"
                autofocus
                required
            >
            @error('email')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="cf-auth-submit" data-loading-text="A enviar...">
            <span>Enviar</span>
        </button>
    </form>

    {{-- Ligação de regresso ao ecrã de início de sessão --}}
    <div class="cf-auth-footer">
        <a href="{{ route('login') }}">
            <i class="fa fa-arrow-left" aria-hidden="true"></i>
            <span>Voltar ao Login</span>
        </a>
    </div>
</div>
@endsection
