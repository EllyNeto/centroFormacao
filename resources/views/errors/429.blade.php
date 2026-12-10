{{-- Página de Erro HTTP 429 — Limite de Tentativas Excedido (Rate Limit) --}}
@extends('errors.layout')

@section('code', '429')
@section('tone', 'warning')
@section('title', 'Demasiados pedidos')
@section('message', 'Foram efectuadas várias tentativas num curto espaço de tempo. Aguarde alguns instantes antes de tentar novamente.')

@section('icon')
    <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
    </svg>
@endsection

@section('actions')
    <button type="button" class="cf-error-btn cf-error-btn-primary" data-error-reload>
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="23 4 23 10 17 10"></polyline>
            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
        </svg>
        <span>Tentar Novamente</span>
    </button>
    <a href="{{ Auth::check() ? route('dashboard.index') : route('login') }}" class="cf-error-btn cf-error-btn-secondary">
        <span>{{ Auth::check() ? 'Voltar ao Painel' : 'Ir para o Login' }}</span>
    </a>
@endsection
