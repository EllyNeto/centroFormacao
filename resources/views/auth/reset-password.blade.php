{{--
    Vista: Redefinição de Palavra-passe (auth/reset-password.blade.php)
    Visual limpo minimalista — Sem CSS/JS inline.
--}}
@extends('layout.auth')

@section('title', 'Redefinir Palavra-passe — Academia')

@section('content')
<div>
    {{-- Título e instruções para definição da nova palavra-passe --}}
    <h1 class="cf-auth-title">Nova Palavra-passe</h1>
    <p class="cf-auth-subtitle">
        Defina uma nova palavra-passe segura com pelo menos 8 caracteres.
    </p>

    {{-- Exibição de erros de validação ou token expirado --}}
    @if ($errors->any())
        <div class="cf-auth-alert cf-auth-alert-error" role="alert">
            <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Formulário de redefinição de palavra-passe com token oculto --}}
    <form action="{{ route('password.update') }}" method="POST" data-auth-form="1" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        {{-- Campo de confirmação do email da conta --}}
        <div class="cf-field">
            <label for="email" class="cf-field-label">Endereço de email</label>
            <input
                type="email"
                id="email"
                name="email"
                class="cf-auth-input @error('email') is-invalid @enderror"
                value="{{ old('email', $email) }}"
                placeholder="nome@academia.ao"
                autocomplete="email"
                required
            >
            @error('email')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        {{-- Campo da nova palavra-passe --}}
        <div class="cf-field">
            <label for="password" class="cf-field-label">Nova palavra-passe</label>
            <input
                type="password"
                id="password"
                name="password"
                class="cf-auth-input @error('password') is-invalid @enderror"
                placeholder="••••••••"
                autocomplete="new-password"
                minlength="8"
                autofocus
                required
            >
            @error('password')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        {{-- Campo de confirmação da nova palavra-passe --}}
        <div class="cf-field">
            <label for="password_confirmation" class="cf-field-label">Confirmar nova palavra-passe</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                class="cf-auth-input"
                placeholder="••••••••"
                autocomplete="new-password"
                minlength="8"
                required
            >
        </div>

        <button type="submit" class="cf-auth-submit" data-loading-text="A guardar...">
            <span>Redefinir Palavra-passe</span>
        </button>
    </form>

    {{-- Ligação de regresso ao início de sessão --}}
    <div class="cf-auth-footer">
        <a href="{{ route('login') }}">
            <i class="fa fa-arrow-left" aria-hidden="true"></i>
            <span>Voltar ao Login</span>
        </a>
    </div>
</div>
@endsection
