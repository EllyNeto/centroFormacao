{{--
    Vista: Edição de Matrícula (admin/registration/edit/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Editar Matrícula')

@section('content')
@php
    $selectedEnrollmentId = old('enrollment_id', $registration->enrollment_id);
    $selectedEnrollment = $selectedEnrollmentId
        ? $enrollments->firstWhere('id', (int) $selectedEnrollmentId)
        : null;
@endphp
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    {{-- Cabeçalho do cartão com código da matrícula e botão de regresso --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0">Editar {{ $registration->formattedCode() }}</h4>
                        <a href="{{ route('registration.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    {{-- Formulário com novalidate: desactiva balões HTML5 para validar exclusivamente com alertas do Laravel --}}
                    <form action="{{ route('registration.update', $registration->id) }}"
                          method="POST"
                          data-registration-form="1"
                          data-has-old-room="1"
                          data-has-old-status="1"
                          novalidate>
                        @csrf
                        @method('PUT')

                        <div id="registrationEnrollmentsData"
                             class="d-none"
                             data-enrollments="{{ json_encode($enrollmentsData, JSON_UNESCAPED_UNICODE) }}"></div>

                        <div class="card-body p-4">
                            {{-- Alerta centralizado do Laravel para erros de validação dos campos --}}
                            <x-alerts type="error" :errors="$errors" />

                            {{-- Aviso informativo quando o pagamento da propina ainda não foi validado --}}
                            @if (! $registration->hasConfirmedPayment())
                                <div class="alert alert-warning mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <span>
                                        <i class="fa fa-exclamation-circle me-1"></i>
                                        O pagamento desta matrícula ainda não foi confirmado. Para activar a matrícula, valide o pagamento primeiro.
                                    </span>
                                    <a href="{{ route('payment.create', ['enrollment_id' => $registration->enrollment_id, 'registration_id' => $registration->id]) }}" class="btn btn-success btn-xs">
                                        <i class="fa fa-money-bill-wave me-1"></i> Registar Pagamento
                                    </a>
                                </div>
                            @endif

                            <div class="row g-3">
                                {{-- Campo de Pesquisa de Candidato (substitui o Select2 e preenche os restantes campos) --}}
                                <div class="col-12">
                                    <label for="candidate_search" class="form-label text-primary font-w600">Pesquisar Candidato <span class="text-danger">*</span></label>
                                    <div class="cf-reg-search-wrapper" data-candidate-search-box>
                                        <input type="hidden" name="enrollment_id" id="enrollment_id" value="{{ $selectedEnrollment ? $selectedEnrollment->id : '' }}">
                                        <div class="cf-reg-search-field">
                                            <i class="fa fa-search cf-reg-search-icon" aria-hidden="true"></i>
                                            <input type="text"
                                                   id="candidate_search"
                                                   class="form-control cf-reg-search-input @error('enrollment_id') is-invalid @enderror"
                                                   value="{{ $selectedEnrollment->name ?? '' }}"
                                                   autocomplete="off"
                                                   role="combobox"
                                                   aria-autocomplete="list"
                                                   aria-expanded="false"
                                                   aria-controls="candidate_search_results">
                                            <button type="button"
                                                    id="candidate_search_clear"
                                                    class="cf-reg-search-clear {{ $selectedEnrollment ? '' : 'd-none' }}"
                                                    aria-label="Limpar pesquisa">
                                                <i class="fa fa-times" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <div id="candidate_search_results" class="cf-reg-search-dropdown" role="listbox"></div>
                                    </div>
                                    @error('enrollment_id')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Dados do Candidato (preenchidos automaticamente pela pesquisa) --}}
                                <div class="col-md-4">
                                    <label for="reg_candidate_name" class="form-label text-primary font-w600">Nome Completo</label>
                                    <input type="text" id="reg_candidate_name" class="form-control cf-reg-autofill-input" value="{{ $selectedEnrollment->name ?? '' }}" readonly>
                                </div>

                                <div class="col-md-4">
                                    <label for="reg_candidate_bi" class="form-label text-primary font-w600">Número do BI</label>
                                    <input type="text" id="reg_candidate_bi" class="form-control cf-reg-autofill-input" value="{{ $selectedEnrollment->number_of_identify ?? '' }}" readonly>
                                </div>

                                <div class="col-md-4">
                                    <label for="reg_candidate_phone" class="form-label text-primary font-w600">Contacto</label>
                                    <input type="text" id="reg_candidate_phone" class="form-control cf-reg-autofill-input" value="{{ $selectedEnrollment->phone ?? '' }}" readonly>
                                </div>

                                <div class="col-md-4">
                                    <label for="reg_candidate_course" class="form-label text-primary font-w600">Curso</label>
                                    <input type="text" id="reg_candidate_course" class="form-control cf-reg-autofill-input" value="{{ $selectedEnrollment?->course?->name ?? '' }}" readonly>
                                </div>

                                <div class="col-md-4">
                                    <label for="reg_candidate_shift" class="form-label text-primary font-w600">Turno</label>
                                    <input type="text" id="reg_candidate_shift" class="form-control cf-reg-autofill-input" value="{{ $selectedEnrollment->shift ?? '' }}" readonly>
                                </div>

                                <div class="col-md-4">
                                    <label for="reg_candidate_payment" class="form-label text-primary font-w600">Situação Financeira</label>
                                    <input type="text" id="reg_candidate_payment" class="form-control cf-reg-autofill-input" value="{{ $selectedEnrollment ? $selectedEnrollment->paymentStatusLabel() : '' }}" readonly>
                                </div>

                                {{-- Turma Atribuída --}}
                                <div class="col-md-4">
                                    <label for="room_id" class="form-label text-primary font-w600">Turma <span class="text-danger">*</span></label>
                                    <select id="room_id" name="room_id" class="form-control select2-select @error('room_id') is-invalid @enderror" required>
                                        <option value=""></option>
                                        @foreach ($rooms as $room)
                                            @php
                                                $isCurrentRoom = (int) $registration->room_id === (int) $room->id;
                                            @endphp
                                            <option value="{{ $room->id }}"
                                                    data-course-id="{{ $room->course_id }}"
                                                    data-shift="{{ $room->shift }}"
                                                    data-full="{{ (!$isCurrentRoom && $room->isFull()) ? '1' : '0' }}"
                                                    {{ old('room_id', $registration->room_id) == $room->id ? 'selected' : '' }}
                                                    {{ (!$isCurrentRoom && $room->isFull()) ? 'disabled' : '' }}>
                                                {{ $room->name }}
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

                                {{-- Ano Lectivo --}}
                                <div class="col-md-4">
                                    <label for="academic_year" class="form-label text-primary font-w600">Ano Lectivo <span class="text-danger">*</span></label>
                                    <input type="text" name="academic_year" id="academic_year" class="form-control @error('academic_year') is-invalid @enderror" value="{{ old('academic_year', $registration->academic_year) }}" required maxlength="20">
                                    @error('academic_year')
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

                        {{-- Rodapé com botão de guardar alterações --}}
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
