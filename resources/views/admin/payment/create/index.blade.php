{{--
    Vista: Registo de Pagamento e Emissão de Factura (admin/payment/create/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Registar Pagamento')

@section('content')
@php
    $resolvedEnrollmentId = old('enrollment_id', $selectedEnrollmentId);
    $selectedEnrollment = $resolvedEnrollmentId
        ? $enrollments->firstWhere('id', (int) $resolvedEnrollmentId)
        : null;
@endphp
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <h4 class="card-title mb-0">Registar Pagamento</h4>
                        <a href="{{ route('payment.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    {{-- Formulário com novalidate: desactiva balões HTML5 para validar exclusivamente com alertas do Laravel --}}
                    <form action="{{ route('payment.store') }}"
                          method="POST"
                          data-payment-form="1"
                          data-has-old-amount="{{ old('amount') !== null ? '1' : '0' }}"
                          data-has-old-registration="{{ old('registration_id', $selectedRegistrationId) ? '1' : '0' }}"
                          novalidate>
                        @csrf

                        <div id="paymentEnrollmentsData"
                             class="d-none"
                             data-enrollments="{{ json_encode($enrollmentsData, JSON_UNESCAPED_UNICODE) }}"></div>

                        <div class="card-body p-4">
                            {{-- Alerta centralizado do Laravel para erros de validação dos campos --}}
                            <x-alerts type="error" :errors="$errors" />

                            <div class="row g-3">
                                {{-- Campo de Pesquisa Instantânea de Candidato (igual ao formulário de Matrícula) --}}
                                <div class="col-12">
                                    <label for="candidate_search" class="form-label text-primary font-w600">Pesquisar Candidato <span class="text-danger">*</span></label>
                                    <div class="cf-reg-search-wrapper" data-candidate-search-box>
                                        <input type="hidden" name="enrollment_id" id="enrollment_id" value="{{ $selectedEnrollment ? $selectedEnrollment->id : '' }}">
                                        <input type="hidden" name="registration_id" id="registration_id" value="{{ old('registration_id', $selectedRegistrationId) }}">
                                        <div class="cf-reg-search-field">
                                            <i class="fa fa-search cf-reg-search-icon" aria-hidden="true"></i>
                                            <input type="text"
                                                   id="candidate_search"
                                                   class="form-control cf-reg-search-input @error('enrollment_id') is-invalid @enderror"
                                                   value="{{ $selectedEnrollment->name ?? '' }}"
                                                   placeholder="Pesquisar formando por nome, BI, telefone, código ou curso..."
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

                                {{-- Categoria / Tipo de Pagamento --}}
                                <div class="col-md-6">
                                    <label for="payment_type" class="form-label text-primary font-w600">Tipo de Pagamento <span class="text-danger">*</span></label>
                                    <select name="payment_type" id="payment_type" class="form-control select2-select @error('payment_type') is-invalid @enderror" required>
                                        @foreach ($types as $typeOption)
                                            <option value="{{ $typeOption }}" {{ old('payment_type', \App\Models\Payment::TYPE_TUITION) === $typeOption ? 'selected' : '' }}>
                                                {{ $typeOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('payment_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Montante a Pagar --}}
                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <label for="amount" class="form-label text-primary font-w600 mb-1">Montante (Kz) <span class="text-danger">*</span></label>
                                        {{-- <button type="button" id="btnFillBalance" class="btn btn-outline-primary btn-preset-val mb-1">
                                            Preencher Saldo
                                        </button> --}}
                                    </div>
                                    <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="0.00" required>
                                    @error('amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Descrição do Valor Adicional 
                                <div class="col-12" id="paymentDescriptionGroup">
                                    <label for="description" class="form-label text-primary font-w600">
                                        Descrição do Item <span id="descriptionRequiredMark" class="text-danger d-none">*</span>
                                    </label>
                                    <input type="text" name="description" id="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description') }}" placeholder="Ex.: Emissão de certificado, apostila impressa, 2.ª chamada..." maxlength="255">
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>--}}

                                {{-- Método de Pagamento --}}
                                <div class="col-md-6">
                                    <label for="payment_method" class="form-label text-primary font-w600">Método de Pagamento <span class="text-danger">*</span></label>
                                    <select name="payment_method" id="payment_method" class="form-control select2-select @error('payment_method') is-invalid @enderror" required>
                                        @foreach ($methods as $method)
                                            <option value="{{ $method }}" {{ old('payment_method', 'Transferência Bancária') === $method ? 'selected' : '' }}>
                                                {{ $method }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('payment_method')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Data do Pagamento --}}
                                <div class="col-md-6">
                                    <label for="payment_date" class="form-label text-primary font-w600">Data do Pagamento <span class="text-danger">*</span></label>
                                    <input type="date" name="payment_date" id="payment_date" class="form-control @error('payment_date') is-invalid @enderror" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                                    @error('payment_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Estado do Pagamento --}}
                                <div class="col-md-6">
                                    <label for="status" class="form-label text-primary font-w600">Estado do Pagamento <span class="text-danger">*</span></label>
                                    <select name="status" id="status" class="form-control select2-select @error('status') is-invalid @enderror" required>
                                        @foreach ($statuses as $statusOption)
                                            <option value="{{ $statusOption }}" {{ old('status', \App\Models\Payment::STATUS_CONFIRMED) === $statusOption ? 'selected' : '' }}>
                                                {{ $statusOption === \App\Models\Payment::STATUS_CONFIRMED ? 'Confirmado' : 'Pendente' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Referência / Comprovativo
                                <div class="col-md-6">
                                    <label for="reference" class="form-label text-primary font-w600">Referência / Comprovativo</label>
                                    <div class="input-group payment-reference-input-group">
                                        <input type="text" name="reference" id="reference" class="form-control @error('reference') is-invalid @enderror" value="{{ old('reference') }}" placeholder="Automática ou referência bancária" maxlength="60">
                                        <button type="button" id="btnGenerateReference" class="input-group-text">
                                            <i class="fa fa-magic me-1"></i> Gerar
                                        </button>
                                    </div>
                                    @error('reference')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div> --}}

                                {{-- Observações 
                                <div class="col-12">
                                    <label for="notes" class="form-label text-primary font-w600">Observações</label>
                                    <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="Detalhes do comprovativo, banco emissor ou notas da secretaria...">{{ old('notes') }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>--}}

                        <div class="card-footer d-flex justify-content-end gap-2 border-top">
                            <a href="{{ route('payment.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" id="btnSubmitPayment" class="btn btn-primary">
                                <i class="fa fa-check-circle me-1"></i> Registar Pagamento
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
