{{--
    Vista: Edição de Pagamento (admin/payment/edit/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Editar Pagamento')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center border-bottom gap-2">
                        <div>
                            <h4 class="card-title mb-0">{{ $payment->invoice_number }}</h4>
                            <small class="text-muted">
                                {{ $payment->enrollment->name ?? 'N/A' }} &bull; {{ $payment->enrollment->course->name ?? 'N/A' }}
                            </small>
                        </div>
                        <a href="{{ route('payment.show', $payment->id) }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Voltar
                        </a>
                    </div>

                    <form action="{{ route('payment.update', $payment->id) }}" method="POST">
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
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                                </div>
                            @endif

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="payment_type" class="form-label text-primary font-w600">Tipo de Pagamento <span class="text-danger">*</span></label>
                                    <select name="payment_type" id="payment_type" class="form-control select2-select @error('payment_type') is-invalid @enderror" required>
                                        @foreach ($types as $typeOption)
                                            <option value="{{ $typeOption }}" {{ old('payment_type', $payment->payment_type ?: \App\Models\Payment::TYPE_TUITION) === $typeOption ? 'selected' : '' }}>
                                                {{ $typeOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('payment_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="description" class="form-label text-primary font-w600">Descrição do Item</label>
                                    <input type="text" name="description" id="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description', $payment->description) }}" maxlength="255">
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="amount" class="form-label text-primary font-w600">Montante (Kz) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $payment->amount) }}" required>
                                    @error('amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="payment_method" class="form-label text-primary font-w600">Método de Pagamento <span class="text-danger">*</span></label>
                                    <select name="payment_method" id="payment_method" class="form-control select2-select @error('payment_method') is-invalid @enderror" required>
                                        @foreach ($methods as $method)
                                            <option value="{{ $method }}" {{ old('payment_method', $payment->payment_method) === $method ? 'selected' : '' }}>
                                                {{ $method }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('payment_method')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label for="payment_date" class="form-label text-primary font-w600">Data do Pagamento <span class="text-danger">*</span></label>
                                    <input type="date" name="payment_date" id="payment_date" class="form-control @error('payment_date') is-invalid @enderror" value="{{ old('payment_date', $payment->payment_date ? $payment->payment_date->format('Y-m-d') : '') }}" required>
                                    @error('payment_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="reference" class="form-label text-primary font-w600">Referência <span class="text-danger">*</span></label>
                                    <input type="text" name="reference" id="reference" class="form-control @error('reference') is-invalid @enderror" value="{{ old('reference', $payment->reference) }}" required maxlength="60">
                                    @error('reference')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="status" class="form-label text-primary font-w600">Estado <span class="text-danger">*</span></label>
                                    <select name="status" id="status" class="form-control select2-select @error('status') is-invalid @enderror" required>
                                        @foreach ($statuses as $statusOption)
                                            <option value="{{ $statusOption }}" {{ old('status', $payment->status) === $statusOption ? 'selected' : '' }}>
                                                {{ $statusOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label for="notes" class="form-label text-primary font-w600">Observações</label>
                                    <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $payment->notes) }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="card-footer d-flex justify-content-end gap-2 border-top">
                            <a href="{{ route('payment.show', $payment->id) }}" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" id="btnSubmitEditPayment" class="btn btn-primary">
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
