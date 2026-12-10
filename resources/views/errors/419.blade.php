{{-- Página de Erro HTTP 419 — Sessão ou Token CSRF Expirado --}}
@extends('errors.layout')

@section('code', '419')
@section('tone', 'warning')
@section('title', 'Sessão expirada')
@section('message', 'A página ficou inactiva durante algum tempo e o token de segurança expirou. Actualize para continuar em segurança.')

@section('icon')
    <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
    </svg>
@endsection

@section('actions')
    <button type="button" class="cf-error-btn cf-error-btn-primary" data-error-reload>
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="23 4 23 10 17 10"></polyline>
            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
        </svg>
        <span>Actualizar Página</span>
    </button>
    <a href="{{ Auth::check() ? route('dashboard.index') : route('login') }}" class="cf-error-btn cf-error-btn-secondary">
        <span>{{ Auth::check() ? 'Voltar ao Painel' : 'Iniciar Sessão' }}</span>
    </a>
@endsection
