<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\AccessRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controlador de Gestão Interna de Utilizadores e Pedidos de Acesso (`UserController`).
 *
 * Exclusivo para Administradores (`role:admin`). Permite definir o nível de cada conta
 * (`Administrador`, `Editor` ou `Visualizador`), editar contas existentes, aprovar
 * automaticamente pedidos de acesso pendentes e gerir acessos com segurança.
 */
class UserController extends Controller
{
    /**
     * Lista todos os utilizadores registados e as solicitações de acesso pendentes.
     */
    public function index(): View
    {
        $users = User::query()
            ->latest('id')
            ->paginate(10);

        $pendingRequests = AccessRequest::query()
            ->where('status', AccessRequest::STATUS_PENDING)
            ->latest('id')
            ->get();

        $totalUsersCount = User::count();
        $pendingRequestsCount = $pendingRequests->count();

        return view('admin.user.list.index', compact(
            'users',
            'pendingRequests',
            'totalUsersCount',
            'pendingRequestsCount',
        ));
    }

    /**
     * Exibe o formulário para cadastrar um novo utilizador (com pré-preenchimento opcional de pedido de acesso).
     */
    public function create(Request $request): View
    {
        $accessRequest = null;

        if ($request->filled('access_request_id')) {
            $accessRequest = AccessRequest::query()
                ->where('id', (int) $request->input('access_request_id'))
                ->where('status', AccessRequest::STATUS_PENDING)
                ->first();
        }

        $roles = User::ROLES;

        return view('admin.user.create.index', compact('accessRequest', 'roles'));
    }

    /**
     * Regista o novo utilizador com o nível escolhido e aprova automaticamente qualquer pedido pendente associado.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $normalizedEmail = mb_strtolower(trim((string) $validated['email']));

        DB::transaction(function () use ($validated, $normalizedEmail): void {
            User::create([
                'name' => trim((string) $validated['name']),
                'email' => $normalizedEmail,
                'role' => (string) $validated['role'],
                'password' => (string) $validated['password'],
                'email_verified_at' => now(),
            ]);

            AccessRequest::query()
                ->where('status', AccessRequest::STATUS_PENDING)
                ->where(function ($query) use ($validated, $normalizedEmail): void {
                    $query->where('email', $normalizedEmail);
                    if (! empty($validated['access_request_id'])) {
                        $query->orWhere('id', (int) $validated['access_request_id']);
                    }
                })
                ->update([
                    'status' => AccessRequest::STATUS_APPROVED,
                    'reviewed_at' => now(),
                ]);
        });

        return redirect()
            ->route('user.index')
            ->with('success', 'Utilizador adicionado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de um utilizador existente.
     */
    public function edit(int $id): View
    {
        $user = User::findOrFail($id);
        $roles = User::ROLES;

        return view('admin.user.edit.index', compact('user', 'roles'));
    }

    /**
     * Actualiza os dados e o nível de acesso do utilizador (impedindo deixar o sistema sem administradores).
     */
    public function update(UpdateUserRequest $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $validated = $request->validated();
        $nextRole = (string) $validated['role'];

        if ($user->isAdmin() && $nextRole !== User::ROLE_ADMIN) {
            if ((int) Auth::id() === (int) $user->id) {
                return back()
                    ->withErrors(['role' => 'Não pode remover o próprio nível de Administrador.'])
                    ->withInput();
            }

            if (User::where('role', User::ROLE_ADMIN)->count() <= 1) {
                return back()
                    ->withErrors(['role' => 'O sistema deve manter pelo menos um Administrador activo.'])
                    ->withInput();
            }
        }

        $payload = [
            'name' => trim((string) $validated['name']),
            'email' => mb_strtolower(trim((string) $validated['email'])),
            'role' => $nextRole,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = (string) $validated['password'];
        }

        $user->update($payload);

        return redirect()
            ->route('user.index')
            ->with('success', 'Utilizador actualizado com sucesso.');
    }

    /**
     * Elimina um utilizador, impedindo auto-eliminação ou remoção do último administrador.
     */
    public function destroy(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ((int) Auth::id() === (int) $user->id) {
            return redirect()
                ->route('user.index')
                ->with('error', 'Não é possível eliminar a conta actualmente autenticada.');
        }

        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return redirect()
                ->route('user.index')
                ->with('error', 'O sistema deve manter pelo menos um Administrador activo.');
        }

        $user->delete();

        return redirect()
            ->route('user.index')
            ->with('success', 'Utilizador eliminado com sucesso.');
    }

    /**
     * Rejeita uma solicitação de acesso pendente.
     */
    public function rejectAccessRequest(int $id): RedirectResponse
    {
        $accessRequest = AccessRequest::findOrFail($id);

        $accessRequest->update([
            'status' => AccessRequest::STATUS_REJECTED,
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('user.index')
            ->with('success', 'Solicitação de acesso rejeitada.');
    }
}
