{{--
    Vista: Editar Utilizador (admin/user/edit/index.blade.php)
    Design System Academia SaaS — Zero CSS/JS inline.
--}}
@extends('layout.main')

@section('title', 'Editar Utilizador')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    {{-- Cabeçalho do cartão com nome do utilizador em edição e botão de regresso --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0">Editar: {{ $user->name }}</h4>
                        <a href="{{ route('user.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    {{-- Formulário com novalidate: desactiva balões HTML5 para validar exclusivamente com alertas do Laravel --}}
                    <form action="{{ route('user.update', $user->id) }}" method="POST" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="card-body p-4">
                            {{-- Alerta centralizado do Laravel para erros de validação dos campos --}}
                            <x-alerts type="error" :errors="$errors" />

                            {{-- Campos editáveis de identificação, perfil e alteração opcional de palavra-passe --}}
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label text-primary font-w600">Nome Completo <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required minlength="3" maxlength="120">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label text-primary font-w600">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required maxlength="255">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label for="role" class="form-label text-primary font-w600">Nível de Acesso <span class="text-danger">*</span></label>
                                    <select name="role" id="role" class="form-control select2-select @error('role') is-invalid @enderror" required>
                                        <option value="{{ \App\Models\User::ROLE_ADMIN }}" {{ old('role', $user->role) === \App\Models\User::ROLE_ADMIN ? 'selected' : '' }}>
                                            Administrador — Acesso total e gestão de utilizadores
                                        </option>
                                        <option value="{{ \App\Models\User::ROLE_EDITOR }}" {{ old('role', $user->role) === \App\Models\User::ROLE_EDITOR ? 'selected' : '' }}>
                                            Editor — Criar, editar e gerir dados académicos e financeiros
                                        </option>
                                        <option value="{{ \App\Models\User::ROLE_VIEWER }}" {{ old('role', $user->role) === \App\Models\User::ROLE_VIEWER ? 'selected' : '' }}>
                                            Visualizador — Apenas visualização, relatórios e impressão
                                        </option>
                                    </select>
                                    @error('role')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="password" class="form-label text-primary font-w600">Nova Palavra-passe</label>
                                    <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Deixe vazio para manter a actual" minlength="8" autocomplete="new-password">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label text-primary font-w600">Confirmar Nova Palavra-passe</label>
                                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="Repita a nova palavra-passe" minlength="8" autocomplete="new-password">
                                </div>
                            </div>
                        </div>

                        {{-- Rodapé do cartão com botão de guardar alterações --}}
                        <div class="card-footer d-flex justify-content-end gap-2 border-top">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save me-1"></i> Guardar Alterações
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
