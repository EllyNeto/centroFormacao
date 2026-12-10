{{-- Página de Erro HTTP 503 — Sistema Temporariamente em Manutenção --}}
@extends('errors.layout')

@section('code', '503')
@section('tone', 'info')
@section('title', 'Sistema em manutenção')
@section('message', 'A Academia está temporariamente indisponível para actualizações de melhoria. Voltaremos dentro de instantes.')

@section('icon')
    <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
    </svg>
@endsection

@section('actions')
    <button type="button" class="cf-error-btn cf-error-btn-primary" data-error-reload>
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="23 4 23 10 17 10"></polyline>
            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
        </svg>
        <span>Verificar Novamente</span>
    </button>
@endsection
