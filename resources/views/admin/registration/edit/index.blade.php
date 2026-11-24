{{--
    Vista: Edição de Matrícula (admin/registration/edit/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Editar Matrícula')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0">Editar {{ $registration->formattedCode() }}</h4>
                        <a href="{{ route('registration.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    <form action="{{ route('registration.update', $registration->id) }}" method="POST" data-registration-form="1">
                        @csrf
                        @method('PUT')

                        <div class="card-body p-4">
                            @if ($errors->any())
                                <div class="alert alert-danger alert-dismissible fade show mb-4">
                                    <h6 class="alert-heading font-w600"><i class="fa fa-exclamation-triangle me-2"></i>Por favor corrija os seguintes erros:</h6>
                                    <ul class="mb-0 ps-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            @endif

                            @if (! $registration->hasConfirmedPayment())
                                <div class="alert alert-warning mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span>
                                        <i class="fa fa-exclamation-circle me-1"></i>
                                        O pagamento desta matrícula ainda não foi confirmado. Para activar a matrícula, valide o pagamento primeiro.
                                    </span>
                                    <a href="{{ route('payment.create', ['enrollment_id' => $registration->enrollment_id, 'registration_id' => $registration->id]) }}" class="btn btn-success btn-xs">
                                        <i class="fa fa-money me-1"></i> Registar Pagamento
                                    </a>
                                </div>
                            @endif

                            <div class="row g-3">
                                {{-- Candidato --}}
                                <div class="col-md-6">
                                    <label for="enrollment_id" class="form-label text-primary font-w600">Candidato <span class="text-danger">*</span></label>
                                    <select id="enrollment_id" name="enrollment_id" class="form-control select2 @error('enrollment_id') is-invalid @enderror" required>
                                        <option value="">Selecione a Inscrição...</option>
                                        @foreach ($enrollments as $enrollment)
                                            <option value="{{ $enrollment->id }}"
                                                    data-course-id="{{ $enrollment->course_id }}"
                                                    {{ old('enrollment_id', $registration->enrollment_id) == $enrollment->id ? 'selected' : '' }}>
                                                {{ $enrollment->formattedCode() }} — {{ $enrollment->name }} ({{ $enrollment->course->name ?? 'N/A' }} • {{ $enrollment->paymentStatusLabel() }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('enrollment_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Turma Atribuída --}}
                                <div class="col-md-6">
                                    <label for="room_id" class="form-label text-primary font-w600">Turma <span class="text-danger">*</span></label>
                                    <select id="room_id" name="room_id" class="form-control select2-select @error('room_id') is-invalid @enderror" required>
                                        <option value="">Selecione a Turma...</option>
                                        @foreach ($rooms as $room)
                                            @php
                                                $isCurrentRoom = (int) $registration->room_id === (int) $room->id;
                                            @endphp
                                            <option value="{{ $room->id }}"
                                                    data-course-id="{{ $room->course_id }}"
                                                    {{ old('room_id', $registration->room_id) == $room->id ? 'selected' : '' }}
                                                    {{ (!$isCurrentRoom && $room->isFull()) ? 'disabled' : '' }}>
                                                {{ $room->name }} — {{ $room->course->name ?? 'N/A' }} ({{ $room->shift }} • {{ (!$isCurrentRoom && $room->isFull()) ? 'Lotada' : $room->availableSeats() . ' vagas livres' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('room_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Ano Lectivo --}}
                                <div class="col-md-4">
                                    <label for="academic_year" class="form-label text-primary font-w600">Ano Lectivo <span class="text-danger">*</span></label>
                                    <input type="text" name="academic_year" id="academic_year" class="form-control @error('academic_year') is-invalid @enderror" value="{{ old('academic_year', $registration->academic_year) }}" required maxlength="20">
                                    @error('academic_year')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Data da Matrícula --}}
                                <div class="col-md-4">
                                    <label for="registration_date" class="form-label text-primary font-w600">Data da Matrícula <span class="text-danger">*</span></label>
                                    <input type="date" name="registration_date" id="registration_date" class="form-control @error('registration_date') is-invalid @enderror" value="{{ old('registration_date', $registration->registration_date ? $registration->registration_date->format('Y-m-d') : '') }}" required>
                                    @error('registration_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Estado da Matrícula --}}
                                <div class="col-md-4">
                                    <label for="status" class="form-label text-primary font-w600">Estado <span class="text-danger">*</span></label>
                                    <select id="status" name="status" class="form-control select2-select @error('status') is-invalid @enderror" required>
                                        @foreach (\App\Models\Registration::STATUSES as $statusOption)
                                            <option value="{{ $statusOption }}" {{ old('status', $registration->status) == $statusOption ? 'selected' : '' }}>
                                                {{ $statusOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Observações --}}
                                <div class="col-12">
                                    <label for="notes" class="form-label text-primary font-w600">Observações</label>
                                    <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $registration->notes) }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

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
