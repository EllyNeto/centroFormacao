{{-- 
    Vista: Formulário de Registo de Novo Curso (admin/course/create/index.blade.php)
    Descrição: Permite cadastrar nome, carga horária em horas, valor em Kwanzas, estado e descrição do curso.
--}}
@extends('layout.main')

@section('title', 'Adicionar Curso')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                        <div>
                            <h4 class="card-title mb-1 text-primary fw-bold">
                                <i class="fa fa-book me-2"></i>Adicionar Curso
                            </h4>
                            <p class="m-0 subtitle text-muted small">Preencha os campos para registar o curso.</p>
                        </div>
                        <a href="{{ route('course.index') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center">
                            <i class="fa fa-arrow-left me-1"></i> Voltar à Listagem
                        </a>
                    </div>

                    <form action="{{ route('course.store') }}" method="POST">
                        @csrf
                        
                        <div class="card-body p-4">
                            @if ($errors->any())
                                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                                    <div class="d-flex align-items-center">
                                        <i class="fa fa-exclamation-circle me-2 fs-18"></i>
                                        <div>
                                            <strong>Corrija os erros assinalados:</strong>
                                            <ul class="mb-0 mt-1 ps-3 small">
                                                @foreach ($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                                </div>
                            @endif

                            <div class="row">
                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="name" class="form-label text-primary fw-semibold">
                                        Nome do Curso <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="name" id="name" 
                                           class="form-control @error('name') is-invalid @enderror"
                                           value="{{ old('name') }}" 
                                           placeholder="Ex: Informática na Óptica do Utilizador" 
                                           required maxlength="255">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="duration" class="form-label text-primary fw-semibold">
                                        Carga Horária (Horas) <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="number" name="duration" id="duration" 
                                               class="form-control @error('duration') is-invalid @enderror"
                                               value="{{ old('duration') }}" 
                                               min="1" 
                                               placeholder="Ex: 40" 
                                               required>
                                        <span class="input-group-text bg-light text-muted">Horas</span>
                                        @error('duration')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="value" class="form-label text-primary fw-semibold">
                                        Preço do Curso (Kz) <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="number" name="value" id="value" 
                                               class="form-control @error('value') is-invalid @enderror"
                                               value="{{ old('value') }}" 
                                               step="0.01" min="0" 
                                               placeholder="0,00" 
                                               required>
                                        <span class="input-group-text bg-light text-muted">Kz</span>
                                        @error('value')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="status" class="form-label text-primary fw-semibold">
                                        Estado <span class="text-danger">*</span>
                                    </label>
                                    <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                                        <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>Activo</option>
                                        <option value="0" {{ old('status') === '0' ? 'selected' : '' }}>Inactivo</option>
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 mb-3">
                                    <label for="description" class="form-label text-primary fw-semibold">
                                        Descrição e Objectivos <span class="text-danger">*</span>
                                    </label>
                                    <textarea name="description" id="description" 
                                              class="form-control @error('description') is-invalid @enderror"
                                              rows="5" 
                                              placeholder="Conteúdo programático e objectivos da formação..." 
                                              required>{{ old('description') }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="card-footer px-4 py-3 bg-light border-top d-flex justify-content-end align-items-center gap-2">
                            <a href="{{ route('course.index') }}" class="btn btn-danger light btn-sm">
                                Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary btn-sm d-inline-flex align-items-center">
                                <i class="fa fa-save me-1"></i> Guardar Curso
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


