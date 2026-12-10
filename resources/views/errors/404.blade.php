{{-- Página de Erro HTTP 404 — Recurso ou Rota Não Encontrada --}}
@extends('errors.layout')

@section('code', '404')
@section('tone', 'primary')
@section('title', 'Página não encontrada')
@section('message', 'O endereço solicitado não existe, foi movido ou já não está disponível no sistema Academia.')

@section('icon')
    <svg viewBox="0 0 24 24" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"></circle>
        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        <line x1="8.5" y1="8.5" x2="13.5" y2="13.5"></line>
        <line x1="13.5" y1="8.5" x2="8.5" y2="13.5"></line>
    </svg>
@endsection
