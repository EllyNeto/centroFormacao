{{-- Página de Erro HTTP 403 — Acesso Restrito por Perfil RBAC --}}
@extends('errors.layout')

@section('code', '403')
@section('tone', 'warning')
@section('title', 'Acesso restrito')
@section('message', 'O seu perfil não tem permissão para aceder a este módulo ou executar esta acção. Contacte o administrador caso necessite de mais privilégios.')

@section('icon')
    <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
        <line x1="9" y1="9" x2="15" y2="15"></line>
        <line x1="15" y1="9" x2="9" y2="15"></line>
    </svg>
@endsection

@if (Auth::check())
    @section('meta')
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
        </svg>
        <span>Nível actual: <strong>{{ Auth::user()->roleLabel() }}</strong></span>
    @endsection
@endif
