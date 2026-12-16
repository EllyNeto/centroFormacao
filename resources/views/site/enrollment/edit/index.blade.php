{{-- 
    Vista: Formulário de Edição de Sala de Aula (admin/classroom/edit/index.blade.php)
    Descrição: Permite editar o número da sala, a capacidade e as observações.
               Exibe aviso informativo sobre a sincronização da capacidade com as turmas associadas.
--}}
@extends('layout.main')

@section('title', 'Editar Sala de Aula')

@section('content')
{{-- Estrutura principal da página --}}
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                {{-- Cartão do Formulário de Edição --}}
                <div class="card">
                    
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h4 class="card-title mb-0">Editar Sala {{ $classroom->number_of_classroom }}</h4>
                        <a href="{{ route('classroom.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>
                    
                    {{-- Formulário de envio PUT com novalidate: a validação é feita pelo Laravel e apresentada em alertas --}}
                    <form action="{{ route('classroom.update', $classroom->id) }}" method="POST" novalidate>
                        @csrf
                        @method('PUT')
                        
                        <div class="card-body">
                            {{-- Alerta centralizado do Laravel para erros de validação dos campos --}}
                            <x-alerts type="error" :errors="$errors" />

                            <div class="row">
                                {{-- Campo: Número da Sala --}}
                                <div class="col-xl-6 col-sm-6 mb-3">
                                    <label for="number_of_classroom" class="form-label text-primary">
                                        Número da Sala <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" min="1" name="number_of_classroom" id="number_of_classroom" 
                                           class="form-control @error('number_of_classroom') is-invalid @enderror" 
                                           value="{{ old('number_of_classroom', $classroom->number_of_classroom) }}" required>
                                    @error('number_of_classroom')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Campo: Capacidade Física de Alunos --}}
                                <div class="col-xl-6 col-sm-6 mb-3">
                                    <label for="capacity" class="form-label text-primary">
                                        Capacidade de Alunos <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" min="1" name="capacity" id="capacity" 
                                           class="form-control @error('capacity') is-invalid @enderror" 
                                           value="{{ old('capacity', $classroom->capacity) }}" required>
                                    <small class="text-muted d-block mt-1">
                                        A alteração da capacidade actualiza a capacidade máxima das turmas desta sala.
                                    </small>
                                    @error('capacity')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Campo: Descrição / Observações Opcionais --}}
                                <div class="col-xl-12 col-sm-12 mb-3">
                                    <label for="description" class="form-label text-primary">Observações </label>
                                    <textarea name="description" id="description" 
                                              class="form-control @error('description') is-invalid @enderror" 
                                              rows="4">{{ old('description', $classroom->description) }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Rodapé do Cartão com botão de actualização --}}
                        <div class="card-footer text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-refresh me-1"></i> Actualizar Sala
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
