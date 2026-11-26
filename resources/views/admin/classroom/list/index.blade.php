{{-- 
    Vista: Listagem de Salas de Aula Físicas (admin/classroom/list/index.blade.php)
    Descrição: Apresenta a tabela responsiva com todas as salas de aula cadastradas, 
               capacidade de lugares, total de turmas associadas e acções disponíveis (Ver, Editar, Eliminar).
--}}
@extends('layout.main')

@section('title', 'Listar Salas de Aula')

@section('content')
{{-- Estrutura principal da página (Theme Container) --}}
<div class="content-body">
	<div class="container-fluid">
		<div class="row">
			<div class="col-xl-12">
				{{-- Cartão Principal da Tabela de Salas --}}
				<div class="card" id="accordion-four">
					
					<div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
						<h4 class="card-title mb-0">Salas de Aula</h4>
						@if (Auth::user()?->canEdit())
							<a href="{{ route('classroom.create') }}" class="btn btn-primary btn-sm" aria-label="Cadastrar nova sala">
								<i class="fa fa-plus me-1"></i> Nova<span class="d-none d-sm-inline"> Sala</span>
							</a>
						@endif
					</div>

					{{-- Corpo do Cartão com tabela de dados --}}
					<div class="card-body p-4">
						
						{{-- Exibição de mensagem de Sucesso das operações (CRUD) --}}
						@if (session('success'))
							<div class="alert alert-success alert-dismissible fade show mb-4">
								<i class="fa fa-check-circle me-2"></i> {{ session('success') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Exibição de mensagem de Erro (ex: bloqueio de eliminação de sala activa) --}}
						@if (session('error'))
							<div class="alert alert-danger alert-dismissible fade show mb-4">
								<i class="fa fa-exclamation-triangle me-2"></i> {{ session('error') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Tabela Responsiva de Salas --}}
						<div class="table-responsive">
							<table id="example4" class="display table table-hover style-1 custom-table cf-mobile-cards">
								<thead>
									<tr>
										<th>Sala</th>
										<th>Capacidade</th>
										<th>Turmas Alocadas</th>
										<th class="text-end">Acções</th>
									</tr>
								</thead>
								<tbody>
									{{-- Iteração sobre a lista de salas registadas --}}
									@forelse ($classrooms as $classroom)
										<tr>
											{{-- Número da Sala --}}
											<td data-label="Sala">
												<a href="{{ route('classroom.show', $classroom->id) }}" class="badge light badge-primary fs-14 fw-bold text-decoration-none">
													Sala {{ $classroom->number_of_classroom }}
												</a>
											</td>

											{{-- Capacidade de Lugares --}}
											<td data-label="Capacidade">
												<i class="fa fa-users me-1 text-muted"></i>
												{{ $classroom->capacity }} lugares
											</td>

											{{-- Total de Turmas Alocadas (contagem calculada no controller) --}}
											<td data-label="Turmas Alocadas">
												<span class="badge light {{ ($classroom->rooms_count ?? 0) > 0 ? 'badge-info' : 'badge-secondary' }}">
													{{ $classroom->rooms_count ?? 0 }} turma(s)
												</span>
											</td>

											{{-- Menu suspenso de acções por registo --}}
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
														<a class="dropdown-item" href="{{ route('classroom.show', $classroom->id) }}">
															<i class="fa fa-eye me-2 text-primary"></i> Ver Detalhes
														</a>
														@if (Auth::user()?->canEdit())
															<a class="dropdown-item" href="{{ route('classroom.edit', $classroom->id) }}">
																<i class="fa fa-edit me-2 text-warning"></i> Editar
															</a>
															<form action="{{ route('classroom.destroy', $classroom->id) }}" method="POST" class="d-inline" data-confirm="Tem a certeza que deseja eliminar a Sala {{ $classroom->number_of_classroom }}?">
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
										{{-- Estado quando não existem salas cadastradas na base de dados --}}
										<tr>
											<td colspan="4" class="text-center py-4 text-muted">
												<i class="fa fa-info-circle me-1"></i> Nenhuma sala de aula registada até ao momento.
											</td>
										</tr>
									@endforelse
								</tbody>
							</table>
						</div>

						@if ($classrooms instanceof \Illuminate\Pagination\LengthAwarePaginator && $classrooms->hasPages())
							<div class="card-footer bg-white border-top">
								{{ $classrooms->links() }}
							</div>
						@endif
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection
