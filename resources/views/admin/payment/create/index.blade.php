{{--
    Vista: Registo de Pagamento, Gestão de Saldos e Emissão de Factura (admin/payment/create/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Registar Pagamento')

@section('content')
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

                    <form action="{{ route('payment.store') }}" method="POST">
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
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                                </div>
                            @endif

                            <div class="row g-4">
                                {{-- Coluna Esquerda: Formulário --}}
                                <div class="col-lg-7">
                                    <div class="row g-3">
                                        {{-- Candidato / Inscrição --}}
                                        <div class="col-12">
                                            <label for="enrollment_id" class="form-label text-primary font-w600">Candidato / Inscrição <span class="text-danger">*</span></label>
                                            <select id="enrollment_id" name="enrollment_id" class="form-control select2 @error('enrollment_id') is-invalid @enderror" required>
                                                <option value="">Pesquisar formando por nome, BI, telefone ou curso...</option>
                                                @foreach ($enrollments as $enrollment)
                                                    @php
                                                        $courseFee = $enrollment->effectiveCourseFee();
                                                        $discount = $enrollment->effectiveDiscountAmount();
                                                        $netFee = $enrollment->netCourseFee();
                                                        $tuitionPaid = $enrollment->confirmedTuitionPaymentsTotal();
                                                        $extrasPaid = $enrollment->confirmedExtraPaymentsTotal();
                                                        $balance = $enrollment->remainingBalance();
                                                        $credit = $enrollment->creditBalance();
                                                        $linkedReg = $enrollment->registrations
                                                            ->whereIn('status', [\App\Models\Registration::STATUS_PENDING, \App\Models\Registration::STATUS_ACTIVE])
                                                            ->sortByDesc('id')
                                                            ->first();
                                                        $imageUrl = $enrollment->image ? asset('storage/' . $enrollment->image) : '';
                                                        $isSelected = (string) old('enrollment_id', $selectedEnrollmentId) === (string) $enrollment->id;
                                                        $statusTag = $enrollment->hasConfirmedPayment()
                                                            ? ($credit > 0 ? 'Liquidado • Crédito: ' . number_format($credit, 2, ',', '.') . ' Kz' : 'Propina Liquidada')
                                                            : 'Saldo: ' . number_format($balance, 2, ',', '.') . ' Kz';
                                                    @endphp
                                                    <option value="{{ $enrollment->id }}"
                                                            data-name="{{ $enrollment->name }}"
                                                            data-bi="{{ $enrollment->number_of_identify }}"
                                                            data-phone="{{ $enrollment->phone }}"
                                                            data-course="{{ $enrollment->course->name ?? 'Não atribuído' }}"
                                                            data-course-value="{{ number_format($courseFee, 2, '.', '') }}"
                                                            data-discount="{{ number_format($discount, 2, '.', '') }}"
                                                            data-net-fee="{{ number_format($netFee, 2, '.', '') }}"
                                                            data-paid="{{ number_format($tuitionPaid, 2, '.', '') }}"
                                                            data-extras="{{ number_format($extrasPaid, 2, '.', '') }}"
                                                            data-balance="{{ number_format($balance, 2, '.', '') }}"
                                                            data-credit="{{ number_format($credit, 2, '.', '') }}"
                                                            data-registration-id="{{ $linkedReg?->id ?? '' }}"
                                                            data-registration-label="{{ $linkedReg ? $linkedReg->formattedCode() . ' (' . $linkedReg->status . ' • ' . ($linkedReg->room->name ?? 'N/A') . ')' : 'Sem matrícula associada' }}"
                                                            data-image="{{ $imageUrl }}"
                                                            {{ $isSelected ? 'selected' : '' }}>
                                                        {{ $enrollment->formattedCode() }} — {{ $enrollment->name }} ({{ $enrollment->course->name ?? 'N/A' }} • {{ $statusTag }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="registration_id" id="registration_id" value="{{ old('registration_id', $selectedRegistrationId) }}">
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
                                                <button type="button" id="btnFillBalance" class="btn btn-outline-primary btn-preset-val mb-1">
                                                    Preencher Saldo
                                                </button>
                                            </div>
                                            <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" placeholder="0.00" required>
                                            @error('amount')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Descrição do Valor Adicional --}}
                                        <div class="col-12" id="paymentDescriptionGroup">
                                            <label for="description" class="form-label text-primary font-w600">
                                                Descrição do Item <span id="descriptionRequiredMark" class="text-danger d-none">*</span>
                                            </label>
                                            <input type="text" name="description" id="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description') }}" placeholder="Ex.: Emissão de certificado, apostila impressa, 2.ª chamada..." maxlength="255">
                                            @error('description')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Confirmação Explícita de Excedente (Saldo a Favor / Crédito) --}}
                                        <div class="col-12 d-none" id="overpaymentConfirmBox">
                                            <div class="alert alert-warning mb-0 py-2 px-3">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input" type="checkbox" value="1" id="confirm_overpayment" name="confirm_overpayment" {{ old('confirm_overpayment') ? 'checked' : '' }}>
                                                    <label class="form-check-label small" for="confirm_overpayment">
                                                        <strong>Confirmar excedente de propina:</strong> o valor ultrapassa o saldo em dívida em <span id="overpaymentExcessLabel">0,00 Kz</span> e ficará registado como <strong>Saldo a Favor (crédito informativo)</strong>.
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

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
                                                        {{ $statusOption === \App\Models\Payment::STATUS_CONFIRMED ? 'Confirmado (Factura + Recibo)' : 'Pendente (Factura Pró-Forma)' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('status')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        {{-- Referência / Comprovativo --}}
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
                                        </div>

                                        {{-- Observações --}}
                                        <div class="col-12">
                                            <label for="notes" class="form-label text-primary font-w600">Observações</label>
                                            <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="Detalhes do comprovativo, banco emissor ou notas da secretaria...">{{ old('notes') }}</textarea>
                                            @error('notes')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                {{-- Coluna Direita: Conta Corrente & Simulação de Saldos --}}
                                <div class="col-lg-5">
                                    <div id="candidatePreviewBox" class="candidate-preview-box h-100">
                                        <h6 class="text-primary font-w700 text-uppercase mb-3">
                                            <i class="fa fa-user-circle me-1"></i> Conta Corrente e Saldos
                                        </h6>

                                        <div id="candidatePreviewPlaceholder" class="text-center py-4 text-muted">
                                            <i class="fa fa-credit-card fa-3x mb-2 opacity-50"></i>
                                            <p class="mb-0 small">Seleccione um formando para consultar os saldos e simular o lançamento.</p>
                                        </div>

                                        <div id="candidatePreviewContent" class="d-none">
                                            <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                                <img id="previewCandidateAvatar" src="" alt="Candidato" class="candidate-avatar-preview me-3 d-none">
                                                <div id="previewCandidateAvatarIcon" class="candidate-avatar-preview-placeholder me-3">
                                                    <i class="fa fa-user"></i>
                                                </div>
                                                <div>
                                                    <h5 id="previewCandidateName" class="mb-0 font-w700">-</h5>
                                                    <small class="text-muted d-block">BI: <span id="previewCandidateBi">-</span></small>
                                                    <small class="text-muted">Tel: <span id="previewCandidatePhone">-</span></small>
                                                </div>
                                            </div>

                                            <div class="mb-2">
                                                <small class="text-muted text-uppercase font-w600 d-block">Curso</small>
                                                <strong id="previewCourseName" class="fs-6">-</strong>
                                            </div>

                                            <div class="mb-3">
                                                <small class="text-muted text-uppercase font-w600 d-block">Matrícula Vinculada</small>
                                                <span id="previewRegistrationLabel" class="badge light badge-info mt-1">-</span>
                                            </div>

                                            <div class="p-3 rounded bg-light border mb-3">
                                                <div class="d-flex justify-content-between mb-1 small">
                                                    <span class="text-muted">Valor Contratado:</span>
                                                    <strong id="previewCoursePrice">0,00 Kz</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1 small d-none" id="previewDiscountRow">
                                                    <span class="text-muted">Desconto:</span>
                                                    <strong id="previewDiscount" class="text-info">- 0,00 Kz</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1 small">
                                                    <span class="text-muted">Valor Líquido (Propina):</span>
                                                    <strong id="previewNetFee">0,00 Kz</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1 small">
                                                    <span class="text-muted">Propina Paga:</span>
                                                    <strong id="previewTotalPaid" class="text-success">0,00 Kz</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1 small d-none" id="previewExtrasRow">
                                                    <span class="text-muted">Taxas Adicionais Pagas:</span>
                                                    <strong id="previewExtrasPaid">0,00 Kz</strong>
                                                </div>
                                                <div class="d-flex justify-content-between pt-2 mt-2 border-top">
                                                    <span class="font-w700">Saldo em Dívida:</span>
                                                    <strong id="previewBalance" class="text-danger fs-5">0,00 Kz</strong>
                                                </div>
                                                <div class="d-flex justify-content-between pt-1 d-none" id="previewCreditRow">
                                                    <span class="font-w600 text-success">Saldo a Favor (Crédito):</span>
                                                    <strong id="previewCredit" class="text-success">0,00 Kz</strong>
                                                </div>
                                            </div>

                                            {{-- Simulação após o lançamento actual --}}
                                            <div class="p-3 rounded border" id="previewSimulationBox">
                                                <small class="text-muted text-uppercase font-w700 d-block mb-2">Previsão Após Este Pagamento</small>
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <span class="text-muted">Novo Saldo em Dívida:</span>
                                                    <strong id="previewAfterBalance">0,00 Kz</strong>
                                                </div>
                                                <div class="d-flex justify-content-between small d-none" id="previewAfterCreditRow">
                                                    <span class="text-success font-w600">Saldo a Favor Resultante:</span>
                                                    <strong id="previewAfterCredit" class="text-success">0,00 Kz</strong>
                                                </div>
                                                <small class="text-muted d-block mt-1 d-none" id="previewExtraNote">
                                                    <i class="fa fa-info-circle me-1"></i>Taxas adicionais não abatem o saldo da propina.
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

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
