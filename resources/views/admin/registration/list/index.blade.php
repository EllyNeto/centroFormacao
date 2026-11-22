{{--
    Vista: Listagem de Matrículas (admin/registration/list/index.blade.php)
    Descrição: Apresenta a tabela responsiva com todas as matrículas registadas,
               candidato, curso, turma atribuída, ano lectivo, estado e acções disponíveis.
--}}
@extends('layout.main')

@section('title', 'Listar Matrículas')

@section('content')
<div class="content-body">
	<div class="container-fluid">
		<div class="row">
			<div class="col-xl-12">
				{{-- Cartão Principal da Tabela de Matrículas --}}
				<div class="card" id="accordion-four">
					{{-- Cabeçalho do Cartão --}}
					<div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center">
						<div>
							<h4 class="card-title mb-1">Gestão de Matrículas</h4>
							<p class="m-0 subtitle text-muted">Atribuição de turmas, controlo por ano lectivo e estado da matrícula.</p>
						</div>
						<a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm">
							<i class="fa fa-plus me-1"></i> Nova Matrícula
						</a>
					</div>

					<div class="card-body p-4">
						{{-- Mensagem de Sucesso --}}
						@if (session('success'))
							<div class="alert alert-success alert-dismissible fade show mb-4">
								<i class="fa fa-check-circle me-2"></i>{{ session('success') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Mensagem de Erro --}}
						@if (session('error'))
							<div class="alert alert-danger alert-dismissible fade show mb-4">
								<i class="fa fa-exclamation-triangle me-2"></i>{{ session('error') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Tabela Responsiva de Matrículas --}}
						<div class="table-responsive">
							<table id="example4" class="display table table-hover style-1 custom-table">
								<thead>
									<tr>
										<th>Código</th>
										<th>Candidato</th>
										<th>Curso</th>
										<th>Turma</th>
										<th>Ano Lectivo</th>
										<th>Estado</th>
										<th class="text-end">Acções</th>
									</tr>
								</thead>
								<tbody>
									@forelse ($registrations as $registration)
										<tr>
											{{-- Código da Matrícula --}}
											<td>
												<span class="badge light badge-primary font-w600">
													{{ $registration->formattedCode() }}
												</span>
											</td>

											{{-- Candidato / Inscrição --}}
											<td>
												<a href="{{ route('registration.show', $registration->id) }}" class="font-w600 text-dark d-block">
													{{ $registration->enrollment->name ?? 'N/A' }}
												</a>
											</td>

											{{-- Curso --}}
											<td>
												<span class="fw-semibold">{{ $registration->enrollment->course->name ?? 'N/A' }}</span>
											</td>

											{{-- Turma Atribuída --}}
											<td>
												<span class="badge light badge-info">
													{{ $registration->room->name ?? 'N/A' }}
												</span>
											</td>

											{{-- Ano Lectivo --}}
											<td>
												<strong>{{ $registration->academic_year }}</strong>
											</td>

											{{-- Estado da Matrícula --}}
											<td>
												<span class="badge light {{ $registration->statusBadgeClass() }}">
													{{ $registration->status }}
												</span>
											</td>

											{{-- Menu de Acções --}}
											<td class="text-end action-cell">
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
													</div>
												</div>
											</td>
										</tr>
									@empty
										<tr>
											<td colspan="7" class="text-center py-4 text-muted">
												<i class="fa fa-info-circle me-1"></i> Nenhuma matrícula registada até ao momento.
											</td>
										</tr>
									@endforelse
								</tbody>
							</table>
						</div>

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
