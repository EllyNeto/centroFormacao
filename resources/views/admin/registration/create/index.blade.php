{{--
    Vista: Registo de Nova Matrícula (admin/registration/create/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Nova Matrícula')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0">Nova Matrícula</h4>
                        <a href="{{ route('registration.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    <form action="{{ route('registration.store') }}" method="POST" data-registration-form="1" data-sync-payment-status="1">
                        @csrf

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

                            @if ($rooms->isEmpty())
                                <div class="alert alert-warning mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span>
                                        <i class="fa fa-exclamation-triangle me-2"></i>
                                        <strong>Cadastre uma turma primeiro.</strong>
                                    </span>
                                    <a href="{{ route('room.create') }}" class="btn btn-primary btn-xs">
                                        <i class="fa fa-plus me-1"></i> Nova Turma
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
                                            @php
                                                $isPaid = $enrollment->hasConfirmedPayment();
                                                $paymentLabel = $enrollment->paymentStatusLabel();
                                            @endphp
                                            <option value="{{ $enrollment->id }}"
                                                    data-course-id="{{ $enrollment->course_id }}"
                                                    data-paid="{{ $isPaid ? '1' : '0' }}"
                                                    {{ old('enrollment_id', request('enrollment_id')) == $enrollment->id ? 'selected' : '' }}>
                                                {{ $enrollment->formattedCode() }} — {{ $enrollment->name }} ({{ $enrollment->course->name ?? 'N/A' }} • {{ $paymentLabel }})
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
                                        <option value="">{{ $rooms->isEmpty() ? 'Cadastre uma turma primeiro' : 'Selecione a Turma...' }}</option>
                                        @foreach ($rooms as $room)
                                            <option value="{{ $room->id }}"
                                                    data-course-id="{{ $room->course_id }}"
                                                    {{ old('room_id') == $room->id ? 'selected' : '' }}
                                                    {{ $room->isFull() ? 'disabled' : '' }}>
                                                {{ $room->name }} — {{ $room->course->name ?? 'N/A' }} ({{ $room->shift }} • {{ $room->isFull() ? 'Lotada' : $room->availableSeats() . ' vagas livres' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div id="noRoomForCourseAlert" class="alert alert-warning mt-2 mb-0 py-2 px-3 small d-none">
                                        <i class="fa fa-exclamation-triangle me-1"></i>
                                        <strong>Cadastre uma turma primeiro.</strong>
                                        <a href="{{ route('room.create') }}" class="alert-link ms-1">Criar turma agora</a>
                                    </div>
                                    @error('room_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Ano Lectivo --}}
                                <div class="col-md-4">
                                    <label for="academic_year" class="form-label text-primary font-w600">Ano Lectivo <span class="text-danger">*</span></label>
                                    <input type="text" name="academic_year" id="academic_year" class="form-control @error('academic_year') is-invalid @enderror" value="{{ old('academic_year', date('Y')) }}" placeholder="Ex: {{ date('Y') }} ou {{ date('Y') }}/{{ date('Y') + 1 }}" required maxlength="20">
                                    @error('academic_year')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Data da Matrícula --}}
                                <div class="col-md-4">
                                    <label for="registration_date" class="form-label text-primary font-w600">Data da Matrícula <span class="text-danger">*</span></label>
                                    <input type="date" name="registration_date" id="registration_date" class="form-control @error('registration_date') is-invalid @enderror" value="{{ old('registration_date', date('Y-m-d')) }}" required>
                                    @error('registration_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Estado da Matrícula --}}
                                <div class="col-md-4">
                                    <label for="status" class="form-label text-primary font-w600">Estado <span class="text-danger">*</span></label>
                                    <select id="status" name="status" class="form-control select2-select @error('status') is-invalid @enderror" required>
                                        @foreach (\App\Models\Registration::STATUSES as $statusOption)
                                            <option value="{{ $statusOption }}" {{ old('status', \App\Models\Registration::STATUS_PENDING) == $statusOption ? 'selected' : '' }}>
                                                {{ $statusOption === \App\Models\Registration::STATUS_PENDING ? 'Pendente (Aguardando Pagamento)' : $statusOption }}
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
                                    <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="Observações adicionais sobre a matrícula...">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="card-footer d-flex justify-content-end gap-2 border-top">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save me-1"></i> Guardar Matrícula
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
