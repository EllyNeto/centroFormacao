{{--
    Vista: Listagem de Formandos Confirmados (admin/student/list/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Formandos')

@section('content')
<div class="content-body">
	<div class="container-fluid">
		{{-- Resumo Rápido --}}
		<div class="row g-3 mb-4">
			<div class="col-6">
				<div class="payment-metric-card d-flex justify-content-between align-items-center">
					<div>
						<small class="text-muted text-uppercase font-w600 d-block mb-1">Total de Formandos</small>
						<h4 class="mb-0 font-w700 text-success">{{ $totalStudents }}</h4>
					</div>
					<div class="payment-metric-icon payment-icon-success">
						<i class="fa fa-graduation-cap"></i>
					</div>
				</div>
			</div>
			<div class="col-6">
				<div class="payment-metric-card d-flex justify-content-between align-items-center">
					<div>
						<small class="text-muted text-uppercase font-w600 d-block mb-1">Turmas com Formandos</small>
						<h4 class="mb-0 font-w700 text-primary">{{ $activeRoomsWithStudents }}</h4>
					</div>
					<div class="payment-metric-icon payment-icon-primary">
						<i class="fa fa-users"></i>
					</div>
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-xl-12">
				<div class="card">
					{{-- Cabeçalho do cartão --}}
					<div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
						<h4 class="card-title mb-0">Formandos</h4>
						@if (Auth::user()?->canEdit())
							<a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm" aria-label="Nova matrícula">
								<i class="fa fa-plus me-1"></i> Nova<span class="d-none d-sm-inline"> Matrícula</span>
							</a>
						@endif
					</div>

					<div class="card-body p-4">
						{{-- Filtros --}}
						<form action="{{ route('student.index') }}" method="GET" class="row g-2 align-items-end mb-4 p-3 border rounded bg-light">
							<div class="col-12 col-md-4 col-lg-3">
								<label for="filter_search" class="form-label small font-w600 text-muted mb-1">Pesquisar</label>
								<input type="text" name="search" id="filter_search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Nome, BI ou nº estudante...">
							</div>
							<div class="col-12 col-sm-6 col-md-4 col-lg-3">
								<label for="filter_course" class="form-label small font-w600 text-muted mb-1">Curso</label>
								<select name="course_id" id="filter_course" class="form-control form-control-sm select2-select">
									<option value="">Todos os Cursos</option>
									@foreach ($courses as $courseOption)
										<option value="{{ $courseOption->id }}" {{ (int) $courseFilter === (int) $courseOption->id ? 'selected' : '' }}>
											{{ $courseOption->name }}
										</option>
									@endforeach
								</select>
							</div>
							<div class="col-12 col-sm-6 col-md-4 col-lg-2">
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
							<div class="col-12 col-sm-6 col-lg-2">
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
								@if ($search !== '' || $courseFilter !== null || $roomFilter !== null || $academicYearFilter !== '')
									<a href="{{ route('student.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpar">
										<i class="fa fa-times"></i>
									</a>
								@endif
							</div>
						</form>

						{{-- Tabela responsiva de formandos com matrícula confirmada --}}
						<div class="table-responsive">
							<table class="display table table-hover style-1 custom-table cf-mobile-cards">
								<thead>
									<tr>
										<th>Nº Estudante</th>
										<th>Formando</th>
										<th>BI</th>
										<th>Curso</th>
										<th>Turma</th>
										<th>Contacto</th>
										<th>Ano Lectivo</th>
										<th class="text-end">Acções</th>
									</tr>
								</thead>
								<tbody>
									@forelse ($students as $student)
										<tr>
											<td data-label="Nº Estudante">
												<span class="badge light badge-success font-w600">
													{{ $student->student_number ?: $student->formattedCode() }}
												</span>
											</td>

											<td data-label="Formando">
												<a href="{{ route('student.show', $student->id) }}" class="font-w600 text-dark d-block">
													{{ $student->enrollment->name ?? 'N/A' }}
												</a>
											</td>

											<td data-label="BI">
												{{ $student->enrollment->number_of_identify ?? 'N/A' }}
											</td>

											<td data-label="Curso">
												<span class="fw-semibold">{{ $student->enrollment->course->name ?? 'N/A' }}</span>
											</td>

											<td data-label="Turma">
												<span class="badge light badge-info">
													{{ $student->room->name ?? 'N/A' }}
												</span>
											</td>

											<td data-label="Contacto">
												{{ $student->enrollment->phone ?? 'N/A' }}
											</td>

											<td data-label="Ano Lectivo">
												<strong>{{ $student->academic_year }}</strong>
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
														<a class="dropdown-item" href="{{ route('student.show', $student->id) }}">
															<i class="fa fa-eye me-2 text-primary"></i> Ver Ficha
														</a>
														<a class="dropdown-item" href="{{ route('registration.show', $student->id) }}">
															<i class="fa fa-id-card-o me-2 text-info"></i> Ver Matrícula
														</a>
														@if ($student->enrollment)
															<a class="dropdown-item" href="{{ route('enrollment.show', $student->enrollment->id) }}">
																<i class="fa fa-file-text-o me-2 text-secondary"></i> Ver Inscrição
															</a>
														@endif
													</div>
												</div>
											</td>
										</tr>
									@empty
										<tr>
											<td colspan="8" class="text-center py-4 text-muted">
												<i class="fa fa-info-circle me-1"></i> Nenhum formando com matrícula confirmada até ao momento.
											</td>
										</tr>
									@endforelse
								</tbody>
							</table>
						</div>

						{{-- Paginação preservando filtros aplicados --}}
						@if ($students instanceof \Illuminate\Pagination\LengthAwarePaginator && $students->hasPages())
							<div class="card-footer bg-white border-top">
								{{ $students->links() }}
							</div>
						@endif
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
@endsection
