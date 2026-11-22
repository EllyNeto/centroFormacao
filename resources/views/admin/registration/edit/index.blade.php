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
                    {{-- Cabeçalho do Cartão --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <div>
                            <h4 class="card-title mb-1">Editar Matrícula: {{ $registration->formattedCode() }}</h4>
                            <p class="m-0 subtitle text-muted">Actualize a turma atribuída, o ano lectivo e o estado da matrícula.</p>
                        </div>
                        <a href="{{ route('registration.index') }}" class="btn btn-primary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar à Listagem
                        </a>
                    </div>

                    <form action="{{ route('registration.update', $registration->id) }}" method="POST">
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
                                                {{ $enrollment->formattedCode() }} — {{ $enrollment->name }} ({{ $enrollment->course->name ?? 'N/A' }} • {{ $enrollment->shift }})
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
                                    <select id="room_id" name="room_id" class="form-control @error('room_id') is-invalid @enderror" required>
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
                                    <select id="status" name="status" class="form-control @error('status') is-invalid @enderror" required>
                                        @foreach (['Activa', 'Concluída', 'Trancada', 'Cancelada'] as $statusOption)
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var enrollmentSelect = document.getElementById('enrollment_id');
    var roomSelect = document.getElementById('room_id');

    function filterRoomsByEnrollment() {
        if (!enrollmentSelect || !roomSelect) return;
        var selectedOption = enrollmentSelect.options[enrollmentSelect.selectedIndex];
        var courseId = selectedOption ? selectedOption.getAttribute('data-course-id') : '';

        roomSelect.querySelectorAll('option').forEach(function (option) {
            var optionCourseId = option.getAttribute('data-course-id');
            if (!optionCourseId || !courseId || optionCourseId === courseId) {
                option.style.display = '';
                if (!option.textContent.includes('Lotada')) {
                    option.disabled = false;
                }
            } else {
                option.style.display = 'none';
                option.disabled = true;
                if (option.selected) {
                    roomSelect.value = '';
                }
            }
        });
    }

    if (enrollmentSelect && roomSelect) {
        enrollmentSelect.addEventListener('change', filterRoomsByEnrollment);
        if (window.jQuery) {
            $(enrollmentSelect).on('change', filterRoomsByEnrollment);
        }
        filterRoomsByEnrollment();
    }
});
</script>
@endpush
