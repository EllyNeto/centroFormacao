{{--
    Vista: Cadastrar Novo Utilizador (admin/user/create/index.blade.php)
    Design System Academia SaaS — Zero CSS/JS inline.
--}}
@extends('layout.main')

@section('title', 'Novo Utilizador')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    {{-- Cabeçalho do cartão com título e botão de regresso --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0">Novo Utilizador</h4>
                        <a href="{{ route('user.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    {{-- Formulário com novalidate: desactiva balões HTML5 para validar exclusivamente com alertas do Laravel --}}
                    <form action="{{ route('user.store') }}" method="POST" novalidate>
                        @csrf

                        <div class="card-body p-4">
                            {{-- Alerta centralizado do Laravel para erros de validação dos campos --}}
                            <x-alerts type="error" :errors="$errors" />

                            {{-- Campos de dados pessoais, perfil RBAC e palavra-passe --}}
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label text-primary font-w600">Nome Completo <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Ex: Maria de Castro" required minlength="3" maxlength="120">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label text-primary font-w600">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="utilizador@academia.ao" required maxlength="255">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label for="role" class="form-label text-primary font-w600">Nível de Acesso <span class="text-danger">*</span></label>
                                    <select name="role" id="role" class="form-control select2-select @error('role') is-invalid @enderror" required>
                                        <option value="{{ \App\Models\User::ROLE_ADMIN }}" {{ old('role') === \App\Models\User::ROLE_ADMIN ? 'selected' : '' }}>
                                            Administrador
                                        </option>
                                        <option value="{{ \App\Models\User::ROLE_EDITOR }}" {{ old('role', \App\Models\User::ROLE_EDITOR) === \App\Models\User::ROLE_EDITOR ? 'selected' : '' }}>
                                            Editor 
                                        </option>
                                        <option value="{{ \App\Models\User::ROLE_VIEWER }}" {{ old('role') === \App\Models\User::ROLE_VIEWER ? 'selected' : '' }}>
                                            Visualizador 
                                        </option>
                                    </select>
                                    @error('role')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="password" class="form-label text-primary font-w600">Palavra-passe <span class="text-danger">*</span></label>
                                    <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Mínimo 8 caracteres" required minlength="8" autocomplete="new-password">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label text-primary font-w600">Confirmar Palavra-passe <span class="text-danger">*</span></label>
                                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="Repita a palavra-passe" required minlength="8" autocomplete="new-password">
                                </div>
                            </div>
                        </div>

                        {{-- Rodapé do cartão com botão de submissão --}}
                        <div class="card-footer d-flex justify-content-end gap-2 border-top">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save me-1"></i> Guardar Utilizador
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
