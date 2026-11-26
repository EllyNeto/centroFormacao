{{--
    Vista: Gestão Interna de Utilizadores e Pedidos de Acesso (admin/user/list/index.blade.php)
    Design System Academia SaaS — Zero CSS/JS inline.
--}}
@extends('layout.main')

@section('title', 'Utilizadores')

@section('content')
<div class="content-body">
    <div class="container-fluid">
        {{-- Resumo Rápido --}}
        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="payment-metric-card d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Utilizadores</small>
                        <h4 class="mb-0 font-w700 text-primary">{{ $totalUsersCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-primary">
                        <i class="fa fa-users"></i>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="payment-metric-card d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted text-uppercase font-w600 d-block mb-1">Pedidos Pendentes</small>
                        <h4 class="mb-0 font-w700 text-warning">{{ $pendingRequestsCount }}</h4>
                    </div>
                    <div class="payment-metric-icon payment-icon-warning">
                        <i class="fa fa-envelope"></i>
                    </div>
                </div>
            </div>
        </div>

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

        {{-- Solicitações de Acesso Pendentes (quando existirem) --}}
        @if ($pendingRequests->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="card-title mb-0">Pedidos de Acesso</h4>
                        <span class="badge light badge-warning">{{ $pendingRequestsCount }}</span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover style-1 custom-table cf-mobile-cards mb-0">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Email</th>
                                    <th>Função / Área</th>
                                    <th>Data</th>
                                    <th class="text-end">Acções</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pendingRequests as $req)
                                    <tr>
                                        <td data-label="Nome">
                                            <div class="cf-cell-content">
                                                <strong class="text-dark d-block">{{ $req->name }}</strong>
                                                @if ($req->message)
                                                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($req->message, 60) }}</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td data-label="Email">{{ $req->email }}</td>
                                        <td data-label="Área">{{ $req->department_or_role ?: '-' }}</td>
                                        <td data-label="Data">{{ $req->created_at ? $req->created_at->format('d/m/Y H:i') : '-' }}</td>
                                        <td data-label="Acções" class="text-end">
                                            <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                                <a href="{{ route('user.create', ['access_request_id' => $req->id]) }}" class="btn btn-primary btn-xs">
                                                    <i class="fa fa-user-plus me-1"></i> Criar Conta
                                                </a>
                                                <form action="{{ route('user.rejectAccessRequest', $req->id) }}" method="POST" class="d-inline" data-confirm="Rejeitar o pedido de acesso de {{ $req->name }}?">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-danger btn-xs" aria-label="Rejeitar pedido">
                                                        <i class="fa fa-times"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- Listagem de Utilizadores Activos --}}
        <div class="card">
            <div class="card-header flex-wrap d-flex justify-content-between px-4 py-3 align-items-center gap-2">
                <h4 class="card-title mb-0">Utilizadores</h4>
                <a href="{{ route('user.create') }}" class="btn btn-primary btn-sm" aria-label="Cadastrar novo utilizador">
                    <i class="fa fa-plus me-1"></i> Novo<span class="d-none d-sm-inline"> Utilizador</span>
                </a>
            </div>

            <div class="card-body p-4">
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
