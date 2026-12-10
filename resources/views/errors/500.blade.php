{{-- Página de Erro HTTP 500 — Erro Interno Inesperado do Servidor --}}
@extends('errors.layout')

@section('code', '500')
@section('tone', 'danger')
@section('title', 'Erro interno do servidor')
@section('message', 'Ocorreu uma falha inesperada ao processar o seu pedido. Tente novamente ou regresse ao painel principal.')

@section('icon')
    <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
        <line x1="12" y1="9" x2="12" y2="13"></line>
        <line x1="12" y1="17" x2="12.01" y2="17"></line>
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
    <a href="{{ url('/') }}" class="cf-error-btn cf-error-btn-secondary">
        <span>Início</span>
    </a>
@endsection
