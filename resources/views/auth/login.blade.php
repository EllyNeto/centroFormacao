{{--
    Vista: Início de Sessão (auth/login.blade.php)
    Visual limpo minimalista — Sem CSS/JS inline, sem registo público.
--}}
@extends('layout.auth')

@section('title', 'Login — Academia')

@section('content')
<div>
    {{-- Alerta informativo de estado (ex.: sessão terminada ou senha redefinida) --}}
    @if (session('status'))
        <div class="cf-auth-alert cf-auth-alert-success" role="status">
            <i class="fa fa-check-circle" aria-hidden="true"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    {{-- Alerta de erro de autenticação ou credenciais inválidas --}}
    @if ($errors->any())
        <div class="cf-auth-alert cf-auth-alert-error" role="alert">
            <i class="fa fa-exclamation-circle" aria-hidden="true"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Formulário de autenticação com validação de email e palavra-passe --}}
    <form action="{{ route('login.store') }}" method="POST" data-auth-form="1" novalidate>
        @csrf

        {{-- Campo de endereço de email --}}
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

        {{-- Campo de palavra-passe --}}
        <div class="cf-field">
            <label for="password" class="cf-field-label">Palavra-passe</label>
            <input
                type="password"
                id="password"
                name="password"
                class="cf-auth-input @error('password') is-invalid @enderror"
                placeholder="••••••••"
                autocomplete="current-password"
                required
            >
            @error('password')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        {{-- Ligação para recuperação de palavra-passe e botão de submissão --}}
        <div class="cf-auth-row">
            <a href="{{ route('password.request') }}" class="cf-auth-link">
                Esqueceu a palavra-passe?
            </a>
        </div>

        <button type="submit" class="cf-auth-submit" data-loading-text="A entrar...">
            <span>Entrar</span>
        </button>
    </form>
</div>
@endsection
