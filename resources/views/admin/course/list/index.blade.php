{{-- 
    Vista: Listagem de Cursos (admin/course/list/index.blade.php)
    Descrição: Apresenta a tabela responsiva com todos os cursos cadastrados,
               carga horária, valor em Kwanzas, estado e acções disponíveis (Ver, Editar, Eliminar).
--}}
@extends('layout.main')

@section('title', 'Listar Cursos')

@section('content')
{{-- Estrutura principal da página (Theme Container) --}}
<div class="content-body">
	<div class="container-fluid">
		<div class="row">
			<div class="col-xl-12">
				{{-- Cartão Principal da Tabela de Cursos --}}
				<div class="card" id="accordion-four">
					
					<div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
						<h4 class="card-title mb-0">Cursos</h4>
						<div class="d-flex flex-wrap gap-2">
							<a href="{{ route('course.report', request()->query()) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-primary btn-sm" aria-label="Gerar relatório de cursos">
								<i class="fa fa-file-lines me-1"></i> Gerar<span class="d-none d-sm-inline"> Relatório</span>
							</a>
							@if (Auth::user()?->canEdit())
								<a href="{{ route('course.create') }}" class="btn btn-primary btn-sm" aria-label="Cadastrar novo curso">
									Novo<span class="d-none d-sm-inline"> Curso</span>
								</a>
							@endif
						</div>
					</div>

					{{-- Corpo do Cartão com tabela de dados --}}
					<div class="card-body p-4">
						{{-- Barra de Filtros --}}
						<form action="{{ route('course.index') }}" method="GET" class="row g-2 align-items-end mb-4 p-3 border rounded bg-light">
							<div class="col-12 col-md-6 col-lg-3">
								<label for="course_search" class="form-label small font-w600 text-muted mb-1">Pesquisar</label>
								<input type="text" name="search" id="course_search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Nome ou descrição...">
							</div>
							<div class="col-12 col-sm-6 col-md-3 col-lg-3">
								<label for="course_area" class="form-label small font-w600 text-muted mb-1">Área Formativa</label>
								<select name="area" id="course_area" class="form-control form-control-sm select2-select">
									<option value="">Todas as Áreas</option>
									@foreach ($areas as $areaKey => $areaLabel)
										<option value="{{ $areaKey }}" {{ $areaFilter === $areaKey ? 'selected' : '' }}>
											{{ $areaLabel }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-md-3 col-lg-2">
								<label for="course_duration_unit" class="form-label small font-w600 text-muted mb-1">Duração</label>
								<select name="duration_unit" id="course_duration_unit" class="form-control form-control-sm select2-select">
									<option value="">Todas</option>
									@foreach ($durationUnits as $unitKey => $unitLabel)
										<option value="{{ $unitKey }}" {{ $durationUnitFilter === $unitKey ? 'selected' : '' }}>
											{{ $unitLabel }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-md-3 col-lg-2">
								<label for="course_status" class="form-label small font-w600 text-muted mb-1">Estado</label>
								<select name="status" id="course_status" class="form-control form-control-sm select2-select">
									<option value="">Todos os Estados</option>
									<option value="1" {{ $statusFilter === '1' ? 'selected' : '' }}>Activo</option>
									<option value="0" {{ $statusFilter === '0' ? 'selected' : '' }}>Inactivo</option>
								</select>
							</div>
							<div class="col-12 col-sm-6 col-md-3 col-lg-2 d-flex gap-2">
								<button type="submit" class="btn btn-primary btn-sm flex-grow-1">
									<i class="fa fa-filter me-1"></i> Filtrar
								</button>
								@if ($search !== '' || $areaFilter !== '' || $statusFilter !== '' || $durationUnitFilter !== '')
									<a href="{{ route('course.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpar filtros" aria-label="Limpar filtros">
										<i class="fa fa-times"></i>
									</a>
								@endif
							</div>
						</form>
						
						{{-- Exibição de mensagem de Sucesso das operações (CRUD) --}}
						@if (session('success'))
							<div class="alert alert-success alert-dismissible fade show mb-4">
								<i class="fa fa-check-circle me-2"></i> {{ session('success') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Exibição de mensagem de Erro --}}
						@if (session('error'))
							<div class="alert alert-danger alert-dismissible fade show mb-4">
								<i class="fa fa-exclamation-triangle me-2"></i> {{ session('error') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Tabela Responsiva de Cursos (Modelo Único) --}}
						<x-module-table :paginator="$courses">
							<x-slot:head>
								<tr>
									<th>Curso</th>
									<th>Carga Horária</th>
									<th>Valor</th>
									<th>Estado</th>
									<th class="text-end">Acções</th>
								</tr>
							</x-slot:head>

							{{-- Iteração sobre a lista de cursos registados --}}
							@forelse ($courses as $course)
										<tr>
											{{-- Nome do Curso --}}
											<td data-label="Curso">
												<a href="{{ route('course.show', $course->id) }}" class="badge light badge-primary fs-14 fw-bold text-decoration-none">
													{{ $course->name }}
												</a>
											</td>

											{{-- Carga Horária --}}
											<td data-label="Carga Horária">
												<i class="fa fa-clock me-1 text-muted"></i>
												{{ $course->formattedDuration() }}
											</td>

											{{-- Valor em Kwanzas --}}
											<td data-label="Valor">
												<span class="fw-bold">{{ number_format($course->value, 2, ',', '.') }} Kz</span>
											</td>

											{{-- Estado do Curso --}}
											<td data-label="Estado">
												<span class="badge light {{ $course->status ? 'badge-success' : 'badge-danger' }}">
													{{ $course->status ? 'Activo' : 'Inactivo' }}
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
														<a class="dropdown-item" href="{{ route('course.show', $course->id) }}">
															<i class="fa fa-eye me-2 text-primary"></i> Ver Detalhes
														</a>
														@if (Auth::user()?->canEdit())
															<a class="dropdown-item" href="{{ route('course.edit', $course->id) }}">
																<i class="fa fa-edit me-2 text-warning"></i> Editar
															</a>
															<form action="{{ route('course.destroy', $course->id) }}" method="POST" class="d-inline" data-confirm="Tem a certeza que deseja eliminar o curso {{ $course->name }}?">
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
										{{-- Estado quando não existem cursos cadastrados na base de dados --}}
										<tr>
											<td colspan="5" class="text-center py-4 text-muted">
												<i class="fa fa-info-circle me-1"></i> Nenhum curso registado até ao momento.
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


