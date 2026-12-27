{{--
    Vista: Pesquisa e Listagem de Finalistas com Emissão de Certificado (admin/graduate/list/index.blade.php)
--}}
@extends('layout.main')

@section('title', 'Finalistas')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        {{-- Resumo Rápido --}}
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="payment-metric-card d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Total de Finalistas</small>
                        <h4 class="mb-0 font-w700 text-success">{{ $totalGraduates }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-success">
                        <i class="fa fa-award"></i>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="payment-metric-card d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Turmas Concluídas</small>
                        <h4 class="mb-0 font-w700 text-primary">{{ $completedRoomsCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-primary">
                        <i class="fa fa-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    {{-- Cabeçalho do cartão --}}
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                        <h4 class="card-title mb-0">Finalistas e Certificados</h4>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('site.graduates.index') }}" target="_blank" rel="noopener noreferrer" data-no-pjax="true" class="btn btn-outline-primary btn-sm">
                                <i class="fa fa-external-link-alt me-1"></i> Pesquisa Pública
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- Filtros de Pesquisa de Finalistas --}}
                        <form action="{{ route('graduate.index') }}" method="GET" class="row g-2 align-items-end mb-4 p-3 border rounded bg-light">
                            <div class="col-12 col-md-4 col-lg-3">
                                <label for="filter_search" class="form-label small font-w600 text-muted mb-1">Pesquisar Finalista</label>
                                <input type="text" name="search" id="filter_search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Nome, BI, nº estudante ou código...">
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
                                <label for="filter_room" class="form-label small font-w600 text-muted mb-1">Turma Concluída</label>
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
                                    <i class="fa fa-search me-1"></i> Pesquisar
                                </button>
                                @if ($search !== '' || $courseFilter !== null || $roomFilter !== null || $academicYearFilter !== '')
                                    <a href="{{ route('graduate.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpar">
                                        <i class="fa fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </form>

                        {{-- Tabela Responsiva de Finalistas (Modelo Único) --}}
                        <x-module-table :paginator="$graduates">
                            <x-slot:head>
                                <tr>
                                    <th>Certificado</th>
                                    <th>Finalista</th>
                                    <th>Documento</th>
                                    <th>Curso</th>
                                    <th>Turma</th>
                                    <th>Conclusão</th>
                                    <th class="text-end">Acções</th>
                                </tr>
                            </x-slot:head>

                            @forelse ($graduates as $graduate)
                                <tr>
                                    <td data-label="Certificado">
                                        <span class="badge light badge-success font-w600 d-block mb-1">
                                            {{ $graduate->certificateCode() }}
                                        </span>
                                        <small class="text-muted">{{ $graduate->student_number ?: $graduate->formattedCode() }}</small>
                                    </td>

                                    <td data-label="Finalista">
                                        <a href="{{ route('student.show', $graduate->id) }}" class="font-w600 text-dark d-block">
                                            {{ $graduate->enrollment->name ?? 'N/A' }}
                                        </a>
                                    </td>

                                    <td data-label="Documento">
                                        {{ $graduate->enrollment ? $graduate->enrollment->formattedDocument() : 'N/A' }}
                                    </td>

                                    <td data-label="Curso">
                                        <span class="fw-semibold">{{ $graduate->enrollment->course->name ?? $graduate->room->course->name ?? 'N/A' }}</span>
                                    </td>

                                    <td data-label="Turma">
                                        <span class="badge light badge-info">
                                            {{ $graduate->room->name ?? 'N/A' }}
                                        </span>
                                    </td>

                                    <td data-label="Conclusão">
                                        <strong>{{ $graduate->certificateCompletionDate()->format('d/m/Y') }}</strong>
                                    </td>

                                    <td data-label="Acções" class="text-end">
                                        <a
                                            href="{{ route('graduate.certificate', $graduate->id) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            data-no-pjax="true"
                                            class="btn btn-primary btn-xs"
                                        >
                                            <i class="fa fa-print me-1"></i> Imprimir Certificado
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="fa fa-info-circle me-1"></i> Nenhum finalista encontrado. Conclua uma turma para disponibilizar certificados.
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
