{{-- Vista: Listagem de Turmas e Listas Nominais (admin/room/list/index.blade.php) --}}
@extends('layout.main')

@section('title', 'Listar Turmas')

@section('content')
<div class="content-body">
	<div class="container-fluid">
		{{-- Resumo Rápido --}}
		<div class="row g-3 mb-4">
			<div class="col-6">
				<div class="payment-metric-card d-flex justify-content-between align-items-center">
					<div>
						<small class="text-muted text-uppercase font-w600 d-block mb-1">Confirmados</small>
						<h4 class="mb-0 font-w700 text-success">{{ $totalConfirmedStudents }}</h4>
					</div>
					<div class="payment-metric-icon payment-icon-success">
						<i class="fa fa-check-circle"></i>
					</div>
				</div>
			</div>
			<div class="col-6">
				<div class="payment-metric-card d-flex justify-content-between align-items-center">
					<div>
						<small class="text-muted text-uppercase font-w600 d-block mb-1">Pendentes</small>
						<h4 class="mb-0 font-w700 text-warning">{{ $totalPendingStudents }}</h4>
					</div>
					<div class="payment-metric-icon payment-icon-warning">
						<i class="fa fa-clock"></i>
					</div>
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-xl-12">
				<div class="card" id="accordion-four">
					{{-- Cabeçalho do cartão com título, relatório geral e botão para nova turma --}}
					<div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
						<h4 class="card-title mb-0">Turmas</h4>
						<div class="d-flex flex-wrap gap-2">
							<a href="{{ route('room.report', request()->query()) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-primary btn-sm" aria-label="Gerar relatório de turmas">
								<i class="fa fa-file-lines me-1"></i> Gerar<span class="d-none d-sm-inline"> Relatório</span>
							</a>
							@if (Auth::user()?->canEdit())
								<a href="{{ route('room.create') }}" class="btn btn-primary btn-sm" aria-label="Cadastrar nova turma">
									Nova<span class="d-none d-sm-inline"> Turma</span>
								</a>
							@endif
						</div>
					</div>

					<div class="card-body p-4">
						{{-- Alertas de feedback de criação, edição ou eliminação --}}
						@if (session('success'))
							<div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
								<i class="fa fa-check-circle me-2"></i> {{ session('success') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						@if (session('error'))
							<div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
								<i class="fa fa-exclamation-triangle me-2"></i> {{ session('error') }}
								<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
							</div>
						@endif

						{{-- Barra de Filtros --}}
						<form action="{{ route('room.index') }}" method="GET" class="row g-2 align-items-end mb-4 p-3 border rounded bg-light">
							<div class="col-12 col-md-4 col-lg-2">
								<label for="room_search" class="form-label small font-w600 text-muted mb-1">Pesquisar</label>
								<input type="text" name="search" id="room_search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Nome da turma...">
							</div>
							<div class="col-12 col-sm-6 col-md-4 col-lg-2">
								<label for="course_id" class="form-label small font-w600 text-muted mb-1">Curso</label>
								<select name="course_id" id="course_id" class="form-control form-control-sm select2-select">
									<option value="">Todos os Cursos</option>
									@foreach ($courses as $course)
										<option value="{{ $course->id }}" {{ (int) $courseFilter === (int) $course->id ? 'selected' : '' }}>
											{{ $course->name }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-md-4 col-lg-2">
								<label for="teacher_id" class="form-label small font-w600 text-muted mb-1">Formador</label>
								<select name="teacher_id" id="teacher_id" class="form-control form-control-sm select2-select">
									<option value="">Todos os Formadores</option>
									@foreach ($teachers as $teacherOption)
										<option value="{{ $teacherOption->id }}" {{ (int) $teacherFilter === (int) $teacherOption->id ? 'selected' : '' }}>
											{{ $teacherOption->name }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-lg-2">
								<label for="shift" class="form-label small font-w600 text-muted mb-1">Turno</label>
								<select name="shift" id="shift" class="form-control form-control-sm select2-select">
									<option value="">Todos os Turnos</option>
									@foreach (['Manhã', 'Tarde', 'Noite'] as $shiftOption)
										<option value="{{ $shiftOption }}" {{ $shiftFilter === $shiftOption ? 'selected' : '' }}>
											{{ $shiftOption }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-lg-2">
								<label for="status" class="form-label small font-w600 text-muted mb-1">Estado</label>
								<select name="status" id="status" class="form-control form-control-sm select2-select">
									<option value="">Todos os Estados</option>
									@foreach (['Aberta', 'Em curso', 'Concluída'] as $statusOption)
										<option value="{{ $statusOption }}" {{ $statusFilter === $statusOption ? 'selected' : '' }}>
											{{ $statusOption }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-lg-2 d-flex gap-2">
								<button type="submit" class="btn btn-primary btn-sm flex-grow-1">
									<i class="fa fa-filter me-1"></i> Filtrar
								</button>
								@if ($search !== '' || $courseFilter !== null || $teacherFilter !== null || $shiftFilter !== '' || $statusFilter !== '')
									<a href="{{ route('room.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpar filtros">
										<i class="fa fa-times"></i>
									</a>
								@endif
							</div>
						</form>

						{{-- Tabela Responsiva de Turmas (Modelo Único) --}}
						<x-module-table :paginator="$rooms">
							<x-slot:head>
								<tr>
									<th>Turma</th>
									<th>Curso</th>
									<th>Formador</th>
									<th>Formandos / Vagas</th>
									<th>Estado</th>
									<th>Lista da Turma</th>
									<th class="text-end">Acções</th>
								</tr>
							</x-slot:head>

							@forelse ($rooms as $room)
										@php
											$confirmed = (int) ($room->confirmed_registrations_count ?? 0);
											$pending = (int) ($room->pending_registrations_count ?? 0);
											$capacity = (int) $room->max_capacity;
										@endphp
										<tr>
											<td data-label="Turma">
												<div class="cf-cell-content">
													<a href="{{ route('room.show', $room->id) }}" class="text-dark font-w600 d-block">
														{{ $room->name }}
													</a>
													<small class="text-muted">{{ $room->shift }} &bull; {{ $room->classroom ? 'Sala ' . $room->classroom->number_of_classroom : 'Sala N/D' }}</small>
												</div>
											</td>

											<td data-label="Curso">
												<span class="badge light badge-primary">{{ $room->course->name ?? 'N/A' }}</span>
											</td>

											<td data-label="Formador">
												<span>{{ $room->teacher->name ?? 'Não atribuído' }}</span>
											</td>

											<td data-label="Formandos / Vagas">
												<div class="cf-cell-content">
													<span class="font-w600 text-success">{{ $confirmed }}/{{ $capacity }}</span>
													<small class="text-muted">confirmado(s)</small>
													@if ($pending > 0)
														<small class="d-block text-warning font-w600">+{{ $pending }} pendente(s)</small>
													@endif
												</div>
											</td>

											<td data-label="Estado">
												@if($room->status == 'Aberta')
													<span class="badge badge-success light">Aberta</span>
												@elseif($room->status == 'Em curso')
													<span class="badge badge-warning light">Em curso</span>
												@elseif($room->status == 'Concluída')
													<span class="badge badge-info light">Concluída</span>
												@else
													<span class="badge badge-danger light">{{ $room->status }}</span>
												@endif
											</td>

											<td data-label="Lista da Turma">
												<div class="d-flex flex-wrap justify-content-end gap-1">
													<a href="{{ route('room.printStudents', $room->id) }}" target="_blank" data-no-pjax="true" class="btn btn-outline-primary btn-xs" title="Imprimir Lista Nominal">
														<i class="fa fa-print me-1"></i> Lista Nominal
													</a>
													<a href="{{ route('room.exportStudents', $room->id) }}" class="btn btn-outline-success btn-xs" title="Exportar Lista em CSV">
														<i class="fa fa-file-csv"></i> CSV
													</a>
												</div>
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
														<a class="dropdown-item" href="{{ route('room.show', $room->id) }}">
															<i class="fa fa-eye me-2 text-primary"></i> Ver Detalhes
														</a>
														<a class="dropdown-item" href="{{ route('room.printStudents', $room->id) }}" target="_blank">
															<i class="fa fa-print me-2 text-info"></i> Imprimir Lista Nominal
														</a>
														<a class="dropdown-item" href="{{ route('room.exportStudents', $room->id) }}">
															<i class="fa fa-file-csv me-2 text-success"></i> Exportar Lista CSV
														</a>
														@if (Auth::user()?->canEdit())
															<a class="dropdown-item" href="{{ route('room.edit', $room->id) }}">
																<i class="fa fa-pencil me-2 text-warning"></i> Editar
															</a>
															<form action="{{ route('room.destroy', $room->id) }}" method="POST" class="d-inline" data-confirm="Tem a certeza que deseja eliminar a turma {{ $room->name }}?">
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
											<td colspan="7" class="text-center py-4 text-muted">
												<i class="fa fa-info-circle me-1"></i> Nenhuma turma registada no sistema.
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
