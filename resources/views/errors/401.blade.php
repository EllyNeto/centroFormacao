@extends('errors.layout')

@section('code', '401')
@section('tone', 'warning')
@section('title', 'Autenticação necessária')
@section('message', 'Precisa de iniciar sessão na Academia para aceder a esta área.')

@section('icon')
    <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
    </svg>
@endsection

@section('actions')
    <a href="{{ route('login') }}" class="cf-error-btn cf-error-btn-primary">
        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
            <polyline points="10 17 15 12 10 7"></polyline>
            <line x1="15" y1="12" x2="3" y2="12"></line>
        </svg>
        <span>Iniciar Sessão</span>
    </a>
    <a href="{{ route('access-request.create') }}" class="cf-error-btn cf-error-btn-secondary">
        <span>Solicitar Acesso</span>
    </a>
@endsection
