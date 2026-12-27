{{-- Vista: Listagem de Formadores (admin/teacher/list/index.blade.php) --}}
@extends('layout.main')

@section('title', 'Listar Formadores')

@section('content')
{{-- Wrappers padrão do tema para enquadramento da página --}}
<div class="content-body">
	<div class="container-fluid">
		<div class="row">
			<div class="col-xl-12">
				{{-- Cartão Principal da Tabela de Formadores --}}
				<div class="card" id="accordion-four">
					<div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
						<h4 class="card-title mb-0">Formadores</h4>
						<div class="d-flex flex-wrap gap-2">
							<a href="{{ route('teacher.report', request()->query()) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-primary btn-sm" aria-label="Gerar relatório de formadores">
								<i class="fa fa-file-lines me-1"></i> Gerar<span class="d-none d-sm-inline"> Relatório</span>
							</a>
							@if (Auth::user()?->canEdit())
								<a href="{{ route('teacher.create') }}" class="btn btn-primary btn-sm" aria-label="Cadastrar novo formador">
									Novo<span class="d-none d-sm-inline"> Formador</span>
								</a>
							@endif
						</div>
					</div>

					<div class="card-body p-4">
						{{-- Barra de Filtros --}}
						<form action="{{ route('teacher.index') }}" method="GET" class="row g-2 align-items-end mb-4 p-3 border rounded bg-light">
							<div class="col-12 col-md-6 col-lg-3">
								<label for="teacher_search" class="form-label small font-w600 text-muted mb-1">Pesquisar</label>
								<input type="text" name="search" id="teacher_search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Nome, BI, email ou telefone...">
							</div>
							<div class="col-12 col-sm-6 col-md-4 col-lg-3">
								<label for="teacher_specialization" class="form-label small font-w600 text-muted mb-1">Especialização</label>
								<select name="specialization" id="teacher_specialization" class="form-control form-control-sm select2-select">
									<option value="">Todas as Especializações</option>
									@foreach ($specializations as $specializationOption)
										<option value="{{ $specializationOption }}" {{ $specializationFilter === $specializationOption ? 'selected' : '' }}>
											{{ $specializationOption }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-md-4 col-lg-2">
								<label for="teacher_gender" class="form-label small font-w600 text-muted mb-1">Género</label>
								<select name="gender" id="teacher_gender" class="form-control form-control-sm select2-select">
									<option value="">Todos</option>
									<option value="Masculino" {{ $genderFilter === 'Masculino' ? 'selected' : '' }}>Masculino</option>
									<option value="Feminino" {{ $genderFilter === 'Feminino' ? 'selected' : '' }}>Feminino</option>
								</select>
							</div>
							<div class="col-12 col-sm-6 col-md-4 col-lg-2">
								<label for="teacher_allocation" class="form-label small font-w600 text-muted mb-1">Alocação</label>
								<select name="allocation" id="teacher_allocation" class="form-control form-control-sm select2-select">
									<option value="">Todos</option>
									<option value="with_rooms" {{ $allocationFilter === 'with_rooms' ? 'selected' : '' }}>Com Turmas</option>
									<option value="without_rooms" {{ $allocationFilter === 'without_rooms' ? 'selected' : '' }}>Sem Turmas</option>
								</select>
							</div>
							<div class="col-12 col-sm-6 col-lg-2 d-flex gap-2">
								<button type="submit" class="btn btn-primary btn-sm flex-grow-1">
									<i class="fa fa-filter me-1"></i> Filtrar
								</button>
								@if ($search !== '' || $specializationFilter !== '' || $genderFilter !== '' || $allocationFilter !== '')
									<a href="{{ route('teacher.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpar filtros" aria-label="Limpar filtros">
										<i class="fa fa-times"></i>
									</a>
								@endif
							</div>
						</form>
						{{-- Exibe mensagem de sucesso após criar, actualizar ou eliminar um formador --}}
						@if (session('success'))
							<div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
								<i class="fa fa-check-circle me-2"></i> {{ session('success') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Exibe mensagem de erro se o formador não puder ser eliminado (ex: turmas activas vinculadas) --}}
						@if (session('error'))
							<div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
								<i class="fa fa-exclamation-triangle me-2"></i> {{ session('error') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Tabela Responsiva de Formadores (Modelo Único) --}}
						<x-module-table :paginator="$teachers">
							<x-slot:head>
								<tr>
									<th>Formador</th>
									<th>Especialização</th>
									<th>Turmas</th>
									<th class="text-end">Acções</th>
								</tr>
							</x-slot:head>

							@forelse ($teachers as $teacher)
										<tr>
											{{-- Nome do Formador --}}
											<td data-label="Formador">
												<a href="{{ route('teacher.show', $teacher->id) }}" class="text-dark font-w600 d-block">
													{{ $teacher->name }}
												</a>
											</td>

											{{-- Especializações --}}
											<td data-label="Especialização">
												<div class="d-flex flex-wrap gap-1">
													@foreach ($teacher->specializations() as $spec)
														<span class="badge light {{ $loop->first ? 'badge-primary' : 'badge-secondary' }}">{{ $spec }}</span>
													@endforeach
												</div>
											</td>

											{{-- Total de Turmas Lecionadas --}}
											<td data-label="Turmas">
												<span class="badge badge-outline-primary">
													{{ $teacher->rooms_count ?? 0 }} {{ ($teacher->rooms_count ?? 0) == 1 ? 'Turma' : 'Turmas' }}
												</span>
											</td>

											{{-- Célula de Acções --}}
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
														<a class="dropdown-item" href="{{ route('teacher.show', $teacher->id) }}">
															<i class="fa fa-eye me-2 text-primary"></i> Ver Detalhes
														</a>
														@if (Auth::user()?->canEdit())
															<a class="dropdown-item" href="{{ route('teacher.edit', $teacher->id) }}">
																<i class="fa fa-pencil me-2 text-warning"></i> Editar
															</a>
															<form action="{{ route('teacher.destroy', $teacher->id) }}" method="POST" class="d-inline" data-confirm="Tem a certeza que deseja eliminar o formador {{ $teacher->name }}?">
																@csrf
																@method('DELETE')
																<button type="submit" class="dropdown-item text-danger border-0 bg-transparent w-100 text-start">
																	<i class="fa fa-trash me-2 text-danger"></i> Eliminar
																</button>
															</form>
														@endif
													</div>
												</div>
											</td>
										</tr>
									@empty
										<tr>
											<td colspan="4" class="text-center py-4 text-muted">
												<i class="fa fa-info-circle me-1"></i> Nenhum formador registado na base de dados.
											</td>
										</tr>
									@endforelse
						</x-module-table>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection