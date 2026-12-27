{{--
    Vista: Registo de Nova Candidatura / Inscrição (admin/enrollment/create/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Registar Inscrição')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0">Registar Inscrição</h4>
                        <a href="{{ route('enrollment.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    {{-- Formulário com novalidate: desactiva balões HTML5 para validar exclusivamente com alertas do Laravel --}}
                    <form action="{{ route('enrollment.store') }}" method="POST" novalidate>
                        @csrf

                        <div class="card-body p-4">
                            {{-- Alerta centralizado do Laravel para erros de validação dos campos --}}
                            <x-alerts type="error" :errors="$errors" class="enrollment-alert" />

                            <div class="row g-4">
                                {{-- Dados Pessoais e Opções Académicas --}}
                                <div class="col-12">
                                    <div class="row g-3">
                                        {{-- Nome Completo --}}
                                        <div class="col-md-6">
                                            <label for="name" class="form-label text-primary font-w600">Nome Completo </label>
                                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Documento de Identificação: escolha do tipo e número do documento --}}
                                        @php
                                            $selectedDocType = old('document_type', 'bi');
                                            $docPlaceholders = [
                                                'bi' => 'Ex.: 007654321LA045',
                                                'passaporte' => 'Ex.: N1234567',
                                                'cartao_residencia' => 'Ex.: CR00123456',
                                                'cedula_pessoal' => 'Ex.: CP123456/2024',
                                                'carta_conducao' => 'Ex.: CC12345678',
                                            ];
                                        @endphp
                                        <div class="col-md-6">
                                            <label for="number_of_identify" class="form-label text-primary font-w600">Documento de Identificação <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <select name="document_type" id="document_type"
                                                        class="form-select @error('document_type') is-invalid @enderror"
                                                        style="max-width: 225px;"
                                                        aria-label="Tipo de documento de identificação"
                                                        required>
                                                    <option value="bi" {{ $selectedDocType === 'bi' ? 'selected' : '' }}>Bilhete de Identidade (BI)</option>
                                                    <option value="passaporte" {{ $selectedDocType === 'passaporte' ? 'selected' : '' }}>Passaporte</option>
                                                    <option value="cartao_residencia" {{ $selectedDocType === 'cartao_residencia' ? 'selected' : '' }}>Cartão de Residência</option>
                                                    <option value="cedula_pessoal" {{ $selectedDocType === 'cedula_pessoal' ? 'selected' : '' }}>Cédula Pessoal</option>
                                                    <option value="carta_conducao" {{ $selectedDocType === 'carta_conducao' ? 'selected' : '' }}>Carta de Condução</option>
                                                </select>
                                                <input type="text" name="number_of_identify" id="number_of_identify"
                                                       class="form-control @error('number_of_identify') is-invalid @enderror"
                                                       value="{{ old('number_of_identify') }}"
                                                       placeholder="{{ $docPlaceholders[$selectedDocType] ?? 'Ex.: 007654321LA045' }}"
                                                       required>
                                            </div>
                                            @error('document_type')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                            @error('number_of_identify')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Email --}}
                                        <div class="col-md-6">
                                            <label for="email" class="form-label text-primary font-w600">Endereço de Email </label>
                                            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Contacto --}}
                                        <div class="col-md-6">
                                            <label for="phone" class="form-label text-primary font-w600">Contacto </label>
                                            <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required>
                                            @error('phone')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Género --}}
                                        <div class="col-md-4">
                                            <label for="gender" class="form-label text-primary font-w600">Género </label>
                                            <select id="gender" name="gender" class="form-control select2-select @error('gender') is-invalid @enderror" required>
                                                <option value="">Seleccione o género...</option>
                                                <option value="Masculino" {{ old('gender') === 'Masculino' ? 'selected' : '' }}>Masculino</option>
                                                <option value="Feminino" {{ old('gender') === 'Feminino' ? 'selected' : '' }}>Feminino</option>
                                            </select>
                                            @error('gender')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Curso --}}
                                        <div class="col-md-4">
                                            <label for="course_id" class="form-label text-primary font-w600">Curso </label>
                                            <select id="course_id" name="course_id" class="form-control select2 @error('course_id') is-invalid @enderror" required>
                                                <option value="">Seleccione o Curso...</option>
                                                @foreach ($courses as $course)
                                                    <option value="{{ $course->id }}" {{ old('course_id') == $course->id ? 'selected' : '' }}>
                                                        {{ $course->name }} </option>
                                                @endforeach
                                            </select>
                                            @error('course_id')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Turno --}}
                                        <div class="col-md-4">
                                            <label for="shift" class="form-label text-primary font-w600">Turno </label>
                                            <select id="shift" name="shift" class="form-control select2-select @error('shift') is-invalid @enderror" required>
                                                <option value="Manhã" {{ old('shift', 'Manhã') == 'Manhã' ? 'selected' : '' }}>Manhã</option>
                                                <option value="Tarde" {{ old('shift') == 'Tarde' ? 'selected' : '' }}>Tarde</option>
                                                <option value="Noite" {{ old('shift') == 'Noite' ? 'selected' : '' }}>Noite</option>
                                            </select>
                                            @error('shift')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                       {{-- @if (Auth::user()?->isAdmin())
                                            <div class="col-12 pt-2 border-top">
                                                <small class="text-muted text-uppercase font-w700 d-block mb-2">Condições Financeiras Especiais (Opcional — Exclusivo Administrador)</small>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="course_fee" class="form-label text-primary font-w600">Valor Contratado (Kz)</label>
                                                <input type="number" step="0.01" min="0" name="course_fee" id="course_fee" class="form-control @error('course_fee') is-invalid @enderror" value="{{ old('course_fee') }}" placeholder="Automático do curso">
                                                @error('course_fee')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label for="discount_amount" class="form-label text-primary font-w600">Desconto / Bolsa (Kz)</label>
                                                <input type="number" step="0.01" min="0" name="discount_amount" id="discount_amount" class="form-control @error('discount_amount') is-invalid @enderror" value="{{ old('discount_amount', '0.00') }}">
                                                @error('discount_amount')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label for="discount_reason" class="form-label text-primary font-w600">Motivo do Ajuste / Desconto</label>
                                                <input type="text" name="discount_reason" id="discount_reason" class="form-control @error('discount_reason') is-invalid @enderror" value="{{ old('discount_reason') }}" placeholder="Ex.: Bolsa parcial, protocolo..." maxlength="255">
                                                @error('discount_reason')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Rodapé do Formulário --}}
                        <div class="card-footer d-flex justify-content-end gap-2 border-top">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save me-1"></i> Submeter Candidatura
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
