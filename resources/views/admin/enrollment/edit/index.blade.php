{{--
    Vista: Edição de Candidatura / Inscrição (admin/enrollment/edit/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Editar Candidatura')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0">Editar: {{ $enrollment->name }}</h4>
                        <a href="{{ route('enrollment.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    <form action="{{ route('enrollment.update', $enrollment->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body p-4">
                            {{-- Alertas de Erro de Validação --}}
                            @if ($errors->any())
                                <div class="alert alert-danger alert-dismissible fade show mb-4 enrollment-alert">
                                    <h6 class="alert-heading font-w600"><i class="fa fa-exclamation-triangle me-2"></i>Por favor corrija os seguintes erros:</h6>
                                    <ul class="mb-0 ps-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            @endif

                            <div class="row g-4">
                                {{-- Dados Pessoais, Curso e Estado --}}
                                <div class="col-12">
                                    <div class="row g-3">
                                        {{-- Nome Completo --}}
                                        <div class="col-md-6">
                                            <label for="name" class="form-label text-primary font-w600">Nome Completo <span class="text-danger">*</span></label>
                                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $enrollment->name) }}" required>
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Número do BI --}}
                                        <div class="col-md-6">
                                            <label for="number_of_identify" class="form-label text-primary font-w600">Número do Bilhete de Identidade <span class="text-danger">*</span></label>
                                            <input type="text" name="number_of_identify" id="number_of_identify" class="form-control @error('number_of_identify') is-invalid @enderror" value="{{ old('number_of_identify', $enrollment->number_of_identify) }}" required>
                                            @error('number_of_identify')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Email --}}
                                        <div class="col-md-6">
                                            <label for="email" class="form-label text-primary font-w600">Endereço de Email <span class="text-danger">*</span></label>
                                            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $enrollment->email) }}" required>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Telefone --}}
                                        <div class="col-md-6">
                                            <label for="phone" class="form-label text-primary font-w600">Telefone <span class="text-danger">*</span></label>
                                            <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $enrollment->phone) }}" required>
                                            @error('phone')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Curso--}}
                                        <div class="col-md-6">
                                            <label for="course_id" class="form-label text-primary font-w600">Curso<span class="text-danger">*</span></label>
                                            <select id="course_id" name="course_id" class="form-control select2 @error('course_id') is-invalid @enderror" required>
                                                <option value="">Selecione o Curso...</option>
                                                @foreach ($courses as $course)
                                                    <option value="{{ $course->id }}" {{ old('course_id', $enrollment->course_id) == $course->id ? 'selected' : '' }}>
                                                        {{ $course->name }} ({{ number_format($course->value, 2, ',', '.') }} Kz)
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('course_id')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{--Turno --}}
                                        <div class="col-md-6">
                                            <label for="shift" class="form-label text-primary font-w600">Turno <span class="text-danger">*</span></label>
                                            <select id="shift" name="shift" class="form-control select2-select @error('shift') is-invalid @enderror" required>
                                                <option value="Manhã" {{ old('shift', $enrollment->shift) == 'Manhã' ? 'selected' : '' }}>Manhã</option>
                                                <option value="Tarde" {{ old('shift', $enrollment->shift) == 'Tarde' ? 'selected' : '' }}>Tarde</option>
                                                <option value="Pós-Laboral" {{ old('shift', $enrollment->shift) == 'Pós-Laboral' ? 'selected' : '' }}>Pós-Laboral</option>
                                            </select>
                                            @error('shift')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Género --}}
                                        <div class="col-md-6">
                                            <label for="gender" class="form-label text-primary font-w600">Género</label>
                                            <select id="gender" name="gender" class="form-control select2-select @error('gender') is-invalid @enderror">
                                                <option value="">Não especificado</option>
                                                @foreach (\App\Models\Enrollment::GENDERS as $genderOption)
                                                    <option value="{{ $genderOption }}" {{ old('gender', $enrollment->gender) === $genderOption ? 'selected' : '' }}>
                                                        {{ $genderOption }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('gender')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Estado da Candidatura --}}
                                        <div class="col-md-6">
                                            <label for="status" class="form-label text-primary font-w600">Estado <span class="text-danger">*</span></label>
                                            <select id="status" name="status" class="form-control select2-select @error('status') is-invalid @enderror" required>
                                                @foreach (['Pendente', 'Pago', 'Matriculado', 'Lista de Espera', 'Cancelado'] as $statusOption)
                                                    <option value="{{ $statusOption }}" {{ old('status', $enrollment->status) == $statusOption ? 'selected' : '' }}>
                                                        {{ $statusOption }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('status')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        @if (Auth::user()?->isAdmin())
                                            <div class="col-12 pt-3 border-top">
                                                <small class="text-muted text-uppercase font-w700 d-block mb-1">Ajuste Financeiro da Inscrição (Exclusivo Administrador)</small>
                                                @if ($enrollment->fee_updated_at)
                                                    <small class="text-muted d-block mb-2">
                                                        Última alteração: {{ $enrollment->fee_updated_at->format('d/m/Y H:i') }}{{ $enrollment->feeUpdatedBy ? ' por ' . $enrollment->feeUpdatedBy->name : '' }}
                                                    </small>
                                                @endif
                                            </div>
                                            <div class="col-md-4">
                                                <label for="course_fee" class="form-label text-primary font-w600">Valor Contratado (Kz)</label>
                                                <input type="number" step="0.01" min="0" name="course_fee" id="course_fee" class="form-control @error('course_fee') is-invalid @enderror" value="{{ old('course_fee', number_format($enrollment->effectiveCourseFee(), 2, '.', '')) }}">
                                                @error('course_fee')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label for="discount_amount" class="form-label text-primary font-w600">Desconto / Bolsa (Kz)</label>
                                                <input type="number" step="0.01" min="0" name="discount_amount" id="discount_amount" class="form-control @error('discount_amount') is-invalid @enderror" value="{{ old('discount_amount', number_format($enrollment->effectiveDiscountAmount(), 2, '.', '')) }}">
                                                @error('discount_amount')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label for="discount_reason" class="form-label text-primary font-w600">Motivo do Ajuste / Desconto</label>
                                                <input type="text" name="discount_reason" id="discount_reason" class="form-control @error('discount_reason') is-invalid @enderror" value="{{ old('discount_reason', $enrollment->discount_reason) }}" maxlength="255">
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
