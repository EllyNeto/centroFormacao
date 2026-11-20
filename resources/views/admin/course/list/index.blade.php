{{-- 
    Vista: Listagem de Cursos (admin/course/list/index.blade.php)
    Descrição: Tabela com os cursos, carga horária, valor em Kwanzas e estado.
--}}
@extends('layout.main')

@section('title', 'Lista de Cursos')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xl-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                        <div>
                            <h4 class="card-title mb-1 text-primary fw-bold">
                                <i class="fa fa-book me-2"></i>Gestão de Cursos
                            </h4>
                            <p class="m-0 subtitle text-muted small">Cursos disponíveis, carga horária e valores de inscrição.</p>
                        </div>
                        <a href="{{ route('course.create') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center">
                            <i class="fa fa-plus me-1"></i> Adicionar Curso
                        </a>
                    </div>

                    <div class="card-body p-4">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                                <i class="fa fa-check-circle me-2"></i> {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                                <i class="fa fa-exclamation-triangle me-2"></i> {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                            </div>
                        @endif

                        @if ($courses->count())
                            <div class="table-responsive">
                                <table class="table table-hover style-1 custom-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">#</th>
                                            <th>Curso</th>
                                            <th>Carga Horária</th>
                                            <th>Valor</th>
                                            <th class="text-center">Estado</th>
                                            <th class="text-end" style="width: 170px;">Acções</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($courses as $course)
                                        <tr>
                                            <td>
                                                <span class="text-muted fw-semibold">
                                                    {{ $loop->iteration + ($courses->currentPage() - 1) * $courses->perPage() }}
                                                </span>
                                            </td>
                                            <td>
                                                <a href="{{ route('course.show', $course->id) }}" class="fw-bold text-primary text-decoration-none d-block">
                                                    {{ $course->name }}
                                                </a>
                                                <small class="text-muted d-block text-truncate" style="max-width: 340px;">
                                                    {{ Str::limit($course->description, 70) }}
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge light badge-info font-w600">
                                                    <i class="fa fa-clock-o me-1"></i> {{ $course->duration }} {{ $course->duration == 1 ? 'hora' : 'horas' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-dark">
                                                    {{ number_format($course->value, 2, ',', '.') }} Kz
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                @if ($course->status)
                                                    <span class="badge light badge-success font-w600">
                                                        <i class="fa fa-check-circle me-1"></i> Activo
                                                    </span>
                                                @else
                                                    <span class="badge light badge-danger font-w600">
                                                        <i class="fa fa-times-circle me-1"></i> Inactivo
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1 justify-content-end">
                                                    <a href="{{ route('course.show', $course->id) }}" class="btn btn-xs btn-outline-info" title="Ver detalhes">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('course.edit', $course->id) }}" class="btn btn-xs btn-outline-primary" title="Editar">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('course.destroy', $course->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Tem a certeza que deseja eliminar o curso {{ addslashes($course->name) }}?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Eliminar">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if ($courses instanceof \Illuminate\Pagination\LengthAwarePaginator && $courses->hasPages())
                                <div class="card-footer bg-white border-top px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <small class="text-muted">
                                        A mostrar <strong>{{ $courses->firstItem() }}</strong> a <strong>{{ $courses->lastItem() }}</strong> de <strong>{{ $courses->total() }}</strong> cursos
                                    </small>
                                    <div>
                                        {{ $courses->links() }}
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="text-center py-5">
                                <div class="mb-3 text-muted">
                                    <i class="fa fa-folder-open-o" style="font-size: 56px; opacity: 0.5;"></i>
                                </div>
                                <h5 class="fw-bold text-dark">Nenhum curso registado</h5>
                                <p class="text-muted mb-4 small">Não existem cursos cadastrados no sistema.</p>
                                <a href="{{ route('course.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-plus me-1"></i> Registar Curso
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection


