{{--
    Vista: Listagem de Matrículas (admin/registration/list/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Listar Matrículas')

@section('content')
<div class="content-body">
	<div class="container-fluid">
		{{-- Resumo Rápido --}}
		<div class="row g-3 mb-4">
			<div class="col-6">
				<div class="payment-metric-card d-flex justify-content-between align-items-center">
					<div>
						<small class="text-muted text-uppercase font-w600 d-block mb-1">Activos</small>
						<h4 class="mb-0 font-w700 text-success">{{ $confirmedCount }}</h4>
					</div>
					<div class="payment-metric-icon payment-icon-success">
						<i class="fa fa-check-circle"></i>
					</div>
				</div>
			</div>
			<div class="col-6">
				<div class="payment-metric-card payment-metric-card-danger d-flex justify-content-between align-items-center">
					<div>
						<small class="text-uppercase font-w600 d-block mb-1">Desactivados</small>
						<h4 class="mb-0 font-w700 text-danger">{{ $pendingCount }}</h4>
					</div>
					<div class="payment-metric-icon payment-icon-danger">
						<i class="fa fa-ban"></i>
					</div>
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-xl-12">
				<div class="card" id="accordion-four">
					{{-- Cabeçalho do cartão com atalhos para relatório, pagamento e nova matrícula --}}
					<div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
						<h4 class="card-title mb-0">Matrículas</h4>
						<div class="d-flex flex-wrap gap-2">
							<a href="{{ route('registration.report', request()->query()) }}" target="_blank" class="btn btn-outline-primary btn-sm" aria-label="Gerar relatório de matrículas">
								<i class="fa fa-file-lines me-1"></i> Gerar<span class="d-none d-sm-inline"> Relatório</span>
							</a>
							@if (Auth::user()?->canEdit())
								<a href="{{ route('payment.create') }}" class="btn btn-outline-success btn-sm" aria-label="Registar pagamento">
									<i class="fa fa-money-bill-wave me-1"></i> Pagamento
								</a>
								<a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm" aria-label="Nova matrícula">
									Nova<span class="d-none d-sm-inline"> Matrícula</span>
								</a>
							@endif
						</div>
					</div>

					<div class="card-body p-4">
						{{-- Alertas de sucesso ou erro das operações CRUD --}}
						@if (session('success'))
							<div class="alert alert-success alert-dismissible fade show mb-4">
								<i class="fa fa-check-circle me-2"></i>{{ session('success') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						@if (session('error'))
							<div class="alert alert-danger alert-dismissible fade show mb-4">
								<i class="fa fa-exclamation-triangle me-2"></i>{{ session('error') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Filtros --}}
						<form action="{{ route('registration.index') }}" method="GET" class="row g-2 align-items-end mb-4 p-3 border rounded bg-light">
							<div class="col-12 col-sm-6 col-lg-3">
								<label for="filter_status" class="form-label small font-w600 text-muted mb-1">Estado</label>
								<select name="status" id="filter_status" class="form-control form-control-sm select2-select">
									<option value="">Todos os Estados</option>
									@foreach (\App\Models\Registration::STATUSES as $statusOption)
										<option value="{{ $statusOption }}" {{ $statusFilter === $statusOption ? 'selected' : '' }}>
											{{ $statusOption }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-lg-4">
								<label for="filter_room" class="form-label small font-w600 text-muted mb-1">Turma</label>
								<select name="room_id" id="filter_room" class="form-control form-control-sm select2-select">
									<option value="">Todas as Turmas</option>
									@foreach ($rooms as $roomOption)
										<option value="{{ $roomOption->id }}" {{ (int) $roomFilter === (int) $roomOption->id ? 'selected' : '' }}>
											{{ $roomOption->name }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-lg-3">
								<label for="filter_year" class="form-label small font-w600 text-muted mb-1">Ano Lectivo</label>
								<select name="academic_year" id="filter_year" class="form-control form-control-sm select2-select">
									<option value="">Todos os Anos</option>
									@foreach ($academicYears as $yearOption)
										<option value="{{ $yearOption }}" {{ $academicYearFilter === $yearOption ? 'selected' : '' }}>
											{{ $yearOption }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-lg-2 d-flex gap-2">
								<button type="submit" class="btn btn-primary btn-sm flex-grow-1">
									<i class="fa fa-filter me-1"></i> Filtrar
								</button>
								@if ($statusFilter !== '' || $roomFilter !== null || $academicYearFilter !== '')
									<a href="{{ route('registration.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpar">
										<i class="fa fa-times"></i>
									</a>
								@endif
							</div>
						</form>

						{{-- Tabela responsiva de matrículas com estado financeiro e acções por registo --}}
						<div class="table-responsive">
							<table class="display table table-hover style-1 custom-table cf-mobile-cards">
								<thead>
									<tr>
										<th>ID</th>
										<th>Candidato</th>
										<th>Curso</th>
										<th>Turma</th>
										<th>Ano Lectivo</th>
										<th>Pagamento</th>
										<th>Estado</th>
										<th class="text-end">Acções</th>
									</tr>
								</thead>
								<tbody>
									@forelse ($registrations as $registration)
										@php
											$latestPayment = $registration->latestPayment();
											$paymentLabel = $registration->enrollment?->paymentStatusLabel() ?? 'Por Pagar';
											$paymentBadge = $registration->enrollment?->paymentStatusBadgeClass() ?? 'badge-danger';
										@endphp
										<tr>
											<td data-label="ID">
												<span class="badge light badge-primary font-w600">
													{{ $registration->formattedCode() }}
												</span>
											</td>

											<td data-label="Candidato">
												<a href="{{ route('registration.show', $registration->id) }}" class="font-w600 text-dark d-block">
													{{ $registration->enrollment->name ?? 'N/A' }}
												</a>
											</td>

											<td data-label="Curso">
												<span class="fw-semibold">{{ $registration->enrollment->course->name ?? 'N/A' }}</span>
											</td>

											<td data-label="Turma">
												<span class="badge light badge-info">
													{{ $registration->room->name ?? 'N/A' }}
												</span>
											</td>

											<td data-label="Ano Lectivo">
												<strong>{{ $registration->academic_year }}</strong>
											</td>

											<td data-label="Pagamento">
												<div class="cf-cell-content">
													<span class="badge light {{ $paymentBadge }}">{{ $paymentLabel }}</span>
													@if ($latestPayment)
														<a href="{{ route('payment.invoice', $latestPayment->id) }}" target="_blank" class="d-block small text-primary mt-1 text-decoration-none">
															<i class="fa fa-file-invoice-dollar me-1"></i>{{ $latestPayment->invoice_number }}
														</a>
													@endif
												</div>
											</td>

											<td data-label="Estado">
												<span class="badge light {{ $registration->statusBadgeClass() }}">
													{{ $registration->status }}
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
														<a class="dropdown-item" href="{{ route('registration.show', $registration->id) }}">
															<i class="fa fa-eye me-2 text-primary"></i> Ver Detalhes
														</a>
														@if (Auth::user()?->canEdit())
															@if (! $registration->hasConfirmedPayment())
																<a class="dropdown-item text-success" href="{{ route('payment.create', ['enrollment_id' => $registration->enrollment_id, 'registration_id' => $registration->id]) }}">
																	<i class="fa fa-money-bill-wave me-2"></i> Registar Pagamento
																</a>
															@elseif ($registration->isPending())
																<form action="{{ route('registration.confirm', $registration->id) }}" method="POST" class="d-inline">
																	@csrf
																	<button type="submit" class="dropdown-item text-success border-0 bg-transparent w-100 text-start">
																		<i class="fa fa-check-circle me-2"></i> Activar Matrícula
																	</button>
																</form>
															@endif
														@endif
														@if ($latestPayment)
															<a class="dropdown-item" href="{{ route('payment.invoice', $latestPayment->id) }}" target="_blank">
																<i class="fa fa-file-invoice-dollar me-2 text-info"></i> Imprimir Factura
															</a>
														@endif
														@if (Auth::user()?->canEdit())
															<a class="dropdown-item" href="{{ route('registration.edit', $registration->id) }}">
																<i class="fa fa-edit me-2 text-warning"></i> Editar
															</a>
															<form action="{{ route('registration.destroy', $registration->id) }}" method="POST" class="d-inline" data-confirm="Tem a certeza que deseja eliminar a matrícula {{ $registration->formattedCode() }}?">
																@csrf
																@method('DELETE')
																<button type="submit" class="dropdown-item text-danger border-0 bg-transparent w-100 text-start">
																	<i class="fa fa-trash me-2"></i> Eliminar
																</button>
															</form>
														@endif
													</div>
												</div>
											</td>
										</tr>
									@empty
										<tr>
											<td colspan="8" class="text-center py-4 text-muted">
												<i class="fa fa-info-circle me-1"></i> Nenhuma matrícula registada até ao momento.
											</td>
										</tr>
									@endforelse
								</tbody>
							</table>
						</div>

						{{-- Paginação preservando filtros aplicados --}}
						@if ($registrations instanceof \Illuminate\Pagination\LengthAwarePaginator && $registrations->hasPages())
							<div class="card-footer bg-white border-top">
								{{ $registrations->links() }}
							</div>
						@endif
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection
