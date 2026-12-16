{{--
    Vista: Listagem de Pagamentos e Facturas (admin/payment/list/index.blade.php)
    Descrição: Apresenta os indicadores financeiros (receita confirmada, pendentes, total de facturas
               e anulados), filtros por pesquisa/estado/método e tabela com acções rápidas de
               confirmação, visualização de detalhes e impressão da factura oficial A4.
--}}
@extends('layout.main')

@section('title', 'Pagamentos e Facturas')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        {{-- 1. Métricas Financeiras (2x2 em mobile, 4 colunas em desktop) --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Receita</small>
                        <h4 class="mb-0 font-w700 text-success">{{ number_format($totalConfirmedAmount, 0, ',', '.') }} Kz</h4>
                        <small class="text-muted cf-mobile-hide">{{ $confirmedCount }} pago(s)</small>
                    </div>
                    <div class="payment-metric-icon payment-icon-success">
                        <i class="fa fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Pendentes</small>
                        <h4 class="mb-0 font-w700 text-warning">{{ number_format($pendingAmount, 0, ',', '.') }} Kz</h4>
                        <small class="text-muted cf-mobile-hide">{{ $pendingCount }} por confirmar</small>
                    </div>
                    <div class="payment-metric-icon payment-icon-warning">
                        <i class="fa fa-clock"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Facturas</small>
                        <h4 class="mb-0 font-w700 text-primary">{{ $totalCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-primary">
                        <i class="fa fa-file-invoice-dollar"></i>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Confirmados</small>
                        <h4 class="mb-0 font-w700 text-success">{{ $confirmedCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-success">
                        <i class="fa fa-circle-check"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Cartão Principal da Tabela --}}
        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                        <h4 class="card-title mb-0">Pagamentos</h4>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('payment.report', request()->query()) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-primary btn-sm" aria-label="Gerar relatório de pagamentos">
                                <i class="fa fa-file-lines me-1"></i> Gerar<span class="d-none d-sm-inline"> Relatório</span>
                            </a>
                            @if (Auth::user()?->canEdit())
                                <a href="{{ route('payment.create') }}" class="btn btn-primary btn-sm" aria-label="Registar pagamento">
                                    Registar<span class="d-none d-sm-inline"> Pagamento</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- Alertas de feedback de criação, confirmação, edição ou eliminação --}}
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show mb-4">
                                <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show mb-4">
                                <i class="fa fa-exclamation-triangle me-2"></i>{{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                            </div>
                        @endif

                        {{-- Barra de Filtros --}}
                        <form action="{{ route('payment.index') }}" method="GET" class="row g-2 align-items-end mb-4 p-3 border rounded bg-light">
                            <div class="col-12 col-md-6 col-lg-3">
                                <label for="search" class="form-label small font-w600 text-muted mb-1">Pesquisar</label>
                                <input type="text" name="search" id="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Factura, recibo, candidato ou BI...">
                            </div>
                            <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                                <label for="type_filter" class="form-label small font-w600 text-muted mb-1">Tipo</label>
                                <select name="payment_type" id="type_filter" class="form-control form-control-sm select2-select">
                                    <option value="">Todos os Tipos</option>
                                    @foreach ($types as $typeOption)
                                        <option value="{{ $typeOption }}" {{ ($typeFilter ?? '') === $typeOption ? 'selected' : '' }}>
                                            {{ $typeOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                                <label for="status_filter" class="form-label small font-w600 text-muted mb-1">Estado</label>
                                <select name="status" id="status_filter" class="form-control form-control-sm select2-select">
                                    <option value="">Todos os Estados</option>
                                    @foreach ($statuses as $statusOption)
                                        <option value="{{ $statusOption }}" {{ $statusFilter === $statusOption ? 'selected' : '' }}>
                                            {{ $statusOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                                <label for="method_filter" class="form-label small font-w600 text-muted mb-1">Método</label>
                                <select name="payment_method" id="method_filter" class="form-control form-control-sm select2-select">
                                    <option value="">Todos os Métodos</option>
                                    @foreach ($methods as $methodOption)
                                        <option value="{{ $methodOption }}" {{ $methodFilter === $methodOption ? 'selected' : '' }}>
                                            {{ $methodOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-lg-2 d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="fa fa-filter me-1"></i> Filtrar
                                </button>
                                @if ($search !== '' || $statusFilter !== '' || $methodFilter !== '' || ($typeFilter ?? '') !== '')
                                    <a href="{{ route('payment.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpar filtros">
                                        <i class="fa fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </form>

                        {{-- Tabela de Pagamentos --}}
                        <div class="table-responsive">
                            <table class="table table-hover style-1 custom-table cf-mobile-cards">
                                <thead>
                                    <tr>
                                        <th>Factura</th>
                                        <th>Candidato / Curso</th>
                                        <th>Matrícula</th>
                                        <th>Montante</th>
                                        <th>Método / Data</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acções</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($payments as $payment)
                                        <tr>
                                            <td data-label="Factura">
                                                <div class="cf-cell-content">
                                                    <a href="{{ route('payment.show', $payment->id) }}" class="badge light badge-primary font-w600 text-decoration-none d-inline-block mb-1">
                                                        {{ $payment->invoice_number }}
                                                    </a>
                                                    @if ($payment->hasReceipt())
                                                        <small class="d-block text-success font-w600">{{ $payment->receipt_number }}</small>
                                                    @endif
                                                    <small class="d-block text-muted">{{ $payment->payment_type ?: \App\Models\Payment::TYPE_TUITION }}</small>
                                                </div>
                                            </td>

                                            <td data-label="Candidato / Curso">
                                                <div class="cf-cell-content">
                                                    <a href="{{ route('enrollment.show', $payment->enrollment_id) }}" class="font-w600 text-dark d-block text-decoration-none">
                                                        {{ $payment->enrollment->name ?? 'N/A' }}
                                                    </a>
                                                    <small class="text-muted">{{ $payment->enrollment->course->name ?? 'N/A' }}</small>
                                                </div>
                                            </td>

                                            <td data-label="Matrícula">
                                                <div class="cf-cell-content">
                                                    @if ($payment->registration)
                                                        <a href="{{ route('registration.show', $payment->registration->id) }}" class="badge light {{ $payment->registration->statusBadgeClass() }} text-decoration-none">
                                                            {{ $payment->registration->formattedCode() }} • {{ $payment->registration->status }}
                                                        </a>
                                                        <small class="d-block text-muted mt-1">{{ $payment->registration->room->name ?? '' }}</small>
                                                    @else
                                                        <span class="text-muted small">Sem matrícula</span>
                                                    @endif
                                                </div>
                                            </td>

                                            <td data-label="Montante">
                                                <strong class="text-dark">{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</strong>
                                            </td>

                                            <td data-label="Método / Data">
                                                <div class="cf-cell-content">
                                                    <span class="d-block">{{ $payment->payment_method }}</span>
                                                    <small class="text-muted">{{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}</small>
                                                </div>
                                            </td>

                                            <td data-label="Estado">
                                                <span class="badge light {{ $payment->statusBadgeClass() }}">
                                                    {{ $payment->status }}
                                                </span>
                                            </td>

                                            <td data-label="Acções" class="text-end action-cell">
                                                <div class="dropdown dropup ms-auto text-end c-pointer">
                                                    <div class="btn-link" data-bs-toggle="dropdown" data-bs-placement="top" aria-expanded="false" role="button">
                                                        <svg width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                                                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                                                <rect x="0" y="0" width="24" height="24"></rect>
                                                                <circle fill="#000000" cx="5" cy="12" r="2"></circle>
                                                                <circle fill="#000000" cx="12" cy="12" r="2"></circle>
                                                                <circle fill="#000000" cx="19" cy="12" r="2"></circle>
                                                            </g>
                                                        </svg>
                                                    </div>
                                                    <div class="dropdown-menu dropdown-menu-end">
                                                        <a class="dropdown-item" href="{{ route('payment.show', $payment->id) }}">
                                                            <i class="fa fa-eye me-2 text-primary"></i> Ver Detalhes
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('payment.invoice', $payment->id) }}" target="_blank" data-no-pjax="true">
                                                            <i class="fa fa-file-invoice-dollar me-2 text-info"></i> Imprimir Factura
                                                        </a>
                                                        @if ($payment->isConfirmed() || $payment->hasReceipt())
                                                            <a class="dropdown-item" href="{{ route('payment.receipt', $payment->id) }}" target="_blank" data-no-pjax="true">
                                                                <i class="fa fa-receipt me-2 text-success"></i> Imprimir Recibo
                                                            </a>
                                                        @endif
                                                        @if (Auth::user()?->canEdit())
                                                            @if ($payment->isPending())
                                                                <form action="{{ route('payment.confirm', $payment->id) }}" method="POST" class="d-inline">
                                                                    @csrf
                                                                    <button type="submit" class="dropdown-item text-success border-0 bg-transparent w-100 text-start">
                                                                        <i class="fa fa-check me-2"></i> Confirmar Pagamento
                                                                    </button>
                                                                </form>
                                                            @endif
                                                            @if (! $payment->isConfirmed())
                                                                <a class="dropdown-item" href="{{ route('payment.edit', $payment->id) }}">
                                                                    <i class="fa fa-edit me-2 text-warning"></i> Editar
                                                                </a>
                                                                <form action="{{ route('payment.destroy', $payment->id) }}" method="POST" class="d-inline" data-confirm="Tem a certeza que deseja eliminar o registo {{ $payment->invoice_number }}?">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="dropdown-item text-danger border-0 bg-transparent w-100 text-start">
                                                                        <i class="fa fa-trash me-2"></i> Eliminar
                                                                    </button>
                                                                </form>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">
                                                <i class="fa fa-info-circle me-1"></i> Nenhum pagamento registado até ao momento.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Paginação dos pagamentos preservando filtros activos --}}
                        @if ($payments instanceof \Illuminate\Pagination\LengthAwarePaginator && $payments->hasPages())
                            <div class="card-footer bg-white border-top">
                                {{ $payments->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
