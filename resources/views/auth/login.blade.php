{{--
    Vista: Início de Sessão (auth/login.blade.php)
    Design System Academia SaaS — Sem CSS/JS inline.
--}}
@extends('layout.auth')

@section('title', 'Entrar — Academia')

@section('content')
<div>
    <h2 class="cf-auth-heading">Bem-vindo de volta</h2>
    <p class="cf-auth-desc">Aceda à sua conta para gerir o centro de formação.</p>

    @if (session('status'))
        <div class="cf-auth-alert cf-auth-alert-success" role="status">
            <i class="fa fa-check-circle"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="cf-auth-alert cf-auth-alert-error" role="alert">
            <i class="fa fa-exclamation-circle"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route('login.store') }}" method="POST" data-auth-form="1" novalidate>
        @csrf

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
                    autofocus
                    required
                >
            </div>
            @error('email')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="cf-field">
            <label for="password" class="cf-field-label">Palavra-passe</label>
            <div class="cf-input-wrap">
                <i class="fa fa-lock cf-input-icon" aria-hidden="true"></i>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="cf-auth-input @error('password') is-invalid @enderror"
                    placeholder="Introduza a palavra-passe"
                    autocomplete="current-password"
                    required
                >
                <button
                    type="button"
                    class="cf-password-toggle"
                    data-toggle-password="password"
                    aria-label="Mostrar ou ocultar palavra-passe"
                    aria-pressed="false"
                    title="Mostrar palavra-passe"
                >
                    <i class="fa fa-eye" aria-hidden="true"></i>
                </button>
            </div>
            @error('password')
                <span class="cf-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="cf-auth-row">
            <label class="cf-checkbox-label">
                <input type="checkbox" name="remember" value="1" class="cf-checkbox" {{ old('remember') ? 'checked' : '' }}>
                <span>Manter sessão iniciada</span>
            </label>
        </div>

        <button type="submit" class="cf-auth-submit" data-loading-text="A entrar...">
            <span>Entrar</span>
            <i class="fa fa-arrow-right" aria-hidden="true"></i>
        </button>
    </form>

    <div class="cf-auth-admin-notice" role="note">
        <i class="fa fa-shield" aria-hidden="true"></i>
        <span>
            Não tem acesso?
            <a href="{{ route('access-request.create') }}" class="cf-auth-notice-link">
                Solicitar acesso ao administrador <i class="fa fa-arrow-right" aria-hidden="true"></i>
            </a>
        </span>
    </div>
</div>
@endsection
