{{-- 
    Vista: Formulário de Edição de Curso (admin/course/edit/index.blade.php)
    Descrição: Permite actualizar o nome, carga horária em horas, valor em Kwanzas, estado e descrição do curso.
--}}
@extends('layout.main')

@section('title', 'Editar Curso')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card shadow-sm border-0">
                    {{-- Cabeçalho do cartão com nome do curso e botão de retorno --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                        <h4 class="card-title mb-0 text-primary fw-bold">
                            <i class="fa fa-edit me-2"></i>Editar: {{ $course->name }}
                        </h4>
                        <a href="{{ route('course.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    {{-- Formulário com novalidate e enctype multipart/form-data para envio opcional de nova imagem --}}
                    <form action="{{ route('course.update', $course->id) }}" method="POST" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PUT')
                        
                        <div class="card-body p-4">
                            {{-- Alerta centralizado do Laravel para erros de validação dos campos --}}
                            <x-alerts type="error" :errors="$errors" />

                            {{-- Campos editáveis do curso --}}
                            <div class="row">
                                {{-- Nome do curso --}}
                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="name" class="form-label text-primary fw-semibold">
                                        Nome do Curso <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="name" id="name" 
                                           class="form-control @error('name') is-invalid @enderror" 
                                           value="{{ old('name', $course->name) }}" 
                                           required maxlength="255">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Carga horária: escolha da unidade (Dias ou Meses) e valor do tempo --}}
                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="duration" class="form-label text-primary fw-semibold">
                                        Carga Horária <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <select name="duration_unit" id="duration_unit"
                                                class="form-select @error('duration_unit') is-invalid @enderror"
                                                style="max-width: 140px;"
                                                aria-label="Unidade de tempo da carga horária"
                                                required>
                                            @foreach (\App\Models\Course::DURATION_UNITS as $unitKey => $unitLabel)
                                                <option value="{{ $unitKey }}" {{ old('duration_unit', $course->resolvedDurationUnit()) === $unitKey ? 'selected' : '' }}>
                                                    {{ $unitLabel }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="number" name="duration" id="duration" 
                                               class="form-control @error('duration') is-invalid @enderror" 
                                               value="{{ old('duration', $course->duration) }}" 
                                               min="1" max="2000"
                                               placeholder="Ex: 15"
                                               required>
                                    </div>
                                    @error('duration_unit')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    @error('duration')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Valor da propina em Kwanzas --}}
                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="value" class="form-label text-primary fw-semibold">
                                        Preço do Curso<span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" name="value" id="value" 
                                               class="form-control @error('value') is-invalid @enderror" 
                                               value="{{ old('value', $course->value) }}" 
                                               required>
                                        <span class="input-group-text bg-light text-muted">Kz</span>
                                        @error('value')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                {{-- Estado de activação (Activo / Inactivo) --}}
                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="status" class="form-label text-primary fw-semibold">
                                        Estado <span class="text-danger">*</span>
                                    </label>
                                    <select name="status" id="status" class="form-select select2-select @error('status') is-invalid @enderror" required>
                                        <option value="1" {{ old('status', $course->status ? '1' : '0') == '1' ? 'selected' : '' }}>Activo</option>
                                        <option value="0" {{ old('status', $course->status ? '1' : '0') == '0' ? 'selected' : '' }}>Inactivo</option>
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Área formativa do curso --}}
                                <div class="col-lg-6 col-md-6 col-sm-12 mb-3">
                                    <label for="area" class="form-label text-primary fw-semibold">
                                        Área Formativa
                                    </label>
                                    <select name="area" id="area" class="form-select select2-select @error('area') is-invalid @enderror">
                                        @foreach (\App\Models\Course::AREAS as $areaKey => $areaLabel)
                                            <option value="{{ $areaKey }}" {{ old('area', $course->resolvedArea()) === $areaKey ? 'selected' : '' }}>
                                                {{ $areaLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('area')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Imagem ilustrativa do curso --}}
                                <div class="col-12 mb-3">
                                    <label for="image" class="form-label text-primary fw-semibold">
                                        Imagem de ilustração do curso
                                    </label>
                                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 mb-2">
                                        <img src="{{ $course->coverImageUrl() }}"
                                             alt="{{ $course->name }}"
                                             class="rounded border object-fit-cover"
                                             style="width: 120px; height: 76px;">
                                        <div class="flex-grow-1">
                                            <input class="form-control @error('image') is-invalid @enderror"
                                                   type="file"
                                                   id="image"
                                                   name="image"
                                                   accept="image/jpeg,image/png,image/webp">
                                            <small class="form-text text-muted">
                                                Deixe vazio para manter a imagem actual. Formatos aceites: JPG, JPEG, PNG ou WEBP (máx. 4 MB).
                                            </small>
                                            @error('image')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                {{-- Descrição ou observações sobre o curso --}}
                                <div class="col-12 mb-3">
                                    <label for="description" class="form-label text-primary fw-semibold">
                                        Observação
                                    </label>
                                    <textarea name="description" id="description" 
                                              class="form-control @error('description') is-invalid @enderror" 
                                              rows="5">{{ old('description', $course->description) }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Rodapé com botão de actualização --}}
                        <div class="card-footer px-4 py-3 bg-light border-top d-flex justify-content-end align-items-center gap-2">
                            <button type="submit" class="btn btn-primary btn-sm d-inline-flex align-items-center">
                                <i class="fa fa-refresh me-1"></i> Actualizar Curso
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const unitSelect = document.getElementById('duration_unit');
        const durationInput = document.getElementById('duration');
        if (!unitSelect || !durationInput) {
            return;
        }

        const placeholders = {
            days: 'Ex: 15',
            months: 'Ex: 3',
        };

        const syncPlaceholder = () => {
            durationInput.placeholder = placeholders[unitSelect.value] || 'Ex: 15';
        };

        unitSelect.addEventListener('change', syncPlaceholder);
        syncPlaceholder();
    });
</script>
@endpush

