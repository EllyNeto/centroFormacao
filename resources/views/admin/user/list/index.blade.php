{{--
    Vista: Gestão Interna de Utilizadores (admin/user/list/index.blade.php)
    Design System Academia SaaS — Zero CSS/JS inline.
--}}
@extends('layout.main')

@section('title', 'Utilizadores')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        {{-- Resumo Rápido --}}
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Utilizadores</small>
                        <h4 class="mb-0 font-w700 text-primary">{{ $totalUsersCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-primary">
                        <i class="fa fa-users"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Administradores</small>
                        <h4 class="mb-0 font-w700 text-primary">{{ $adminsCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-primary">
                        <i class="fa fa-shield"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Editores</small>
                        <h4 class="mb-0 font-w700 text-info">{{ $editorsCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-info">
                        <i class="fa fa-pencil"></i>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="payment-metric-card h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Visualizadores</small>
                        <h4 class="mb-0 font-w700 text-secondary">{{ $viewersCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-secondary">
                        <i class="fa fa-eye"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Mensagens de feedback das operações de criação, edição e eliminação --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4">
                <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4">
                <i class="fa fa-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        {{-- Listagem de Utilizadores Activos --}}
        <div class="card">
            <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                <h4 class="card-title mb-0">Utilizadores</h4>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('activity-log.index') }}" class="btn btn-outline-secondary btn-sm" aria-label="Ver histórico de actividade">
                        <i class="fa fa-history me-1"></i> Logs<span class="d-none d-sm-inline"> de Actividade</span>
                    </a>
                    <a href="{{ route('user.create') }}" class="btn btn-primary btn-sm" aria-label="Cadastrar novo utilizador">
                        <i class="fa fa-plus me-1"></i> Novo<span class="d-none d-sm-inline"> Utilizador</span>
                    </a>
                </div>
            </div>

            <div class="card-body p-4">
                {{-- Tabela responsiva com os utilizadores, perfis RBAC e menu de acções --}}
                <div class="table-responsive">
                    <table class="table table-hover style-1 custom-table cf-mobile-cards mb-0">
                        <thead>
                            <tr>
                                <th>Utilizador</th>
                                <th>Email</th>
                                <th>Nível</th>
                                <th>Criado em</th>
                                <th class="text-end">Acções</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $user)
                                <tr>
                                    <td data-label="Utilizador">
                                        <div class="d-inline-flex align-items-center gap-2">
                                            <strong class="text-dark">{{ $user->name }}</strong>
                                            @if (Auth::id() === $user->id)
                                                <span class="badge light badge-primary">Você</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td data-label="Email">{{ $user->email }}</td>
                                    <td data-label="Nível">
                                        <span class="badge light {{ $user->roleBadgeClass() }}">
                                            {{ $user->roleLabel() }}
                                        </span>
                                    </td>
                                    <td data-label="Criado em">{{ $user->created_at ? $user->created_at->format('d/m/Y') : '-' }}</td>
                                    <td data-label="Acções" class="text-end action-cell">
                                        <div class="dropdown dropup ms-auto text-end c-pointer">
                                            <button type="button" class="btn-link border-0 bg-transparent" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Acções para {{ $user->name }}">
                                                <svg width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                                                    <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                                        <rect x="0" y="0" width="24" height="24"></rect>
                                                        <circle fill="#000000" cx="5" cy="12" r="2"></circle>
                                                        <circle fill="#000000" cx="12" cy="12" r="2"></circle>
                                                        <circle fill="#000000" cx="19" cy="12" r="2"></circle>
                                                    </g>
                                                </svg>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <a class="dropdown-item" href="{{ route('user.edit', $user->id) }}">
                                                    <i class="fa fa-edit me-2 text-warning"></i> Editar
                                                </a>
                                                @if (Auth::id() !== $user->id)
                                                    <form action="{{ route('user.destroy', $user->id) }}" method="POST" class="d-inline" data-confirm="Tem a certeza que deseja eliminar o utilizador {{ $user->name }}?">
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
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="fa fa-info-circle me-1"></i> Nenhum utilizador registado.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Links de paginação quando houver múltiplas páginas --}}
                @if ($users instanceof \Illuminate\Pagination\LengthAwarePaginator && $users->hasPages())
                    <div class="card-footer bg-white border-top">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
