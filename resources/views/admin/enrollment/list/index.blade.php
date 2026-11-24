{{--
    Vista: Listagem de Inscrições (admin/enrollment/list/index.blade.php)
    Descrição: Apresenta a tabela responsiva com todas as inscrições/candidaturas registadas,
               curso pretendido, turma atribuída, estado e acções disponíveis.
--}}
@extends('layout.main')

@section('title', 'Listar Inscrições')

@section('content')
<div class="content-body">
	<div class="container-fluid">
		<div class="row">
			<div class="col-xl-12">
				{{-- Cartão Principal da Tabela de Inscrições --}}
				<div class="card" id="accordion-four">
					<div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
						<h4 class="card-title mb-0">Inscrições</h4>
						@if (Auth::user()?->canEdit())
							<a href="{{ route('enrollment.create') }}" class="btn btn-primary btn-sm" aria-label="Registar nova inscrição">
								<i class="fa fa-plus me-1"></i> Nova<span class="d-none d-sm-inline"> Inscrição</span>
							</a>
						@endif
					</div>

					<div class="card-body p-4">
						{{-- Mensagem de Sucesso --}}
						@if (session('success'))
							<div class="alert alert-success alert-dismissible fade show mb-4 enrollment-alert">
								<i class="fa fa-check-circle me-2"></i>{{ session('success') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Mensagem de Aviso (ex: Lista de Espera) --}}
						@if (session('warning'))
							<div class="alert alert-warning alert-dismissible fade show mb-4 enrollment-alert">
								<i class="fa fa-exclamation-triangle me-2"></i>{{ session('warning') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Mensagem de Erro --}}
						@if (session('error'))
							<div class="alert alert-danger alert-dismissible fade show mb-4 enrollment-alert">
								<i class="fa fa-times-circle me-2"></i>{{ session('error') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Tabela Responsiva de Inscrições --}}
						<div class="table-responsive">
							<table id="example4" class="display table table-hover style-1 custom-table cf-mobile-cards">
								<thead>
									<tr>
										<th>Código</th>
										<th>Candidato</th>
										<th>Curso</th>
										<th>Turno</th>
										<th>Estado</th>
										<th class="text-end">Acções</th>
									</tr>
								</thead>
								<tbody>
									@forelse ($enrollments as $enrollment)
										<tr>
											{{-- Código Oficial da Candidatura --}}
											<td data-label="Código">
												<span class="badge light badge-primary font-w600">
													{{ $enrollment->formattedCode() }}
												</span>
											</td>

											{{-- Nome do Candidato --}}
											<td data-label="Candidato">
												<a href="{{ route('enrollment.show', $enrollment->id) }}" class="font-w600 text-dark d-block">
													{{ $enrollment->name }}
												</a>
											</td>

											{{-- Curso--}}
											<td data-label="Curso">
												<span class="fw-semibold">{{ $enrollment->course->name ?? 'N/A' }}</span>
											</td>

											{{--Turno --}}
											<td data-label="Turno">
												<span class="badge light badge-info">{{ $enrollment->shift }}</span>
											</td>

											{{-- Estado da Candidatura --}}
											<td data-label="Estado">
												<span class="badge light {{ $enrollment->statusBadgeClass() }}">
													{{ $enrollment->status }}
												</span>
											</td>

											{{-- Coluna de Acções com Menu Dropdown --}}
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
														<a class="dropdown-item" href="{{ route('enrollment.show', $enrollment->id) }}">
															<i class="fa fa-eye me-2 text-primary"></i> Ver Detalhes
														</a>
														@if (Auth::user()?->canEdit())
															@if (! $enrollment->hasConfirmedPayment())
																<a class="dropdown-item text-success" href="{{ route('payment.create', ['enrollment_id' => $enrollment->id]) }}">
																	<i class="fa fa-money me-2"></i> Registar Pagamento
																</a>
															@endif
															<a class="dropdown-item" href="{{ route('registration.create', ['enrollment_id' => $enrollment->id]) }}">
																<i class="fa fa-id-card-o me-2 text-info"></i> Criar Matrícula
															</a>
															<a class="dropdown-item" href="{{ route('enrollment.edit', $enrollment->id) }}">
																<i class="fa fa-edit me-2 text-warning"></i> Editar
															</a>
															<form action="{{ route('enrollment.destroy', $enrollment->id) }}" method="POST" class="d-inline" data-confirm="Tem a certeza que deseja eliminar a candidatura de {{ $enrollment->name }}?">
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
											<td colspan="6" class="text-center py-4 text-muted">
												<i class="fa fa-info-circle me-1"></i> Nenhuma candidatura ou inscrição registada até ao momento.
											</td>
										</tr>
									@endforelse
								</tbody>
							</table>
						</div>

						@if ($enrollments instanceof \Illuminate\Pagination\LengthAwarePaginator && $enrollments->hasPages())
							<div class="card-footer bg-white border-top">
								{{ $enrollments->links() }}
							</div>
						@endif
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection
