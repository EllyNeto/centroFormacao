<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controlador de Gestão Interna de Utilizadores (`UserController`).
 *
 * Exclusivo para Administradores (`role:admin`). Permite definir o nível de cada conta
 * (`Administrador`, `Editor` ou `Visualizador`), editar contas existentes e gerir
 * acessos com segurança.
 */
class UserController extends Controller
{
    /**
     * Lista todos os utilizadores registados e o resumo por nível de acesso.
     */
    public function index(): View
    {
        $users = User::query()
            ->latest('id')
            ->paginate(10);

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $totalUsersCount = (int) $roleCounts->sum();
        $adminsCount = (int) ($roleCounts[User::ROLE_ADMIN] ?? 0);
        $editorsCount = (int) ($roleCounts[User::ROLE_EDITOR] ?? 0);
        $viewersCount = (int) ($roleCounts[User::ROLE_VIEWER] ?? 0);

        return view('admin.user.list.index', compact(
            'users',
            'totalUsersCount',
            'adminsCount',
            'editorsCount',
            'viewersCount',
        ));
    }

    /**
     * Exibe o formulário para cadastrar um novo utilizador.
     */
    public function create(): View
    {
        $roles = User::ROLES;

        return view('admin.user.create.index', compact('roles'));
    }

    /**
     * Regista o novo utilizador com o nível de acesso escolhido.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $normalizedEmail = mb_strtolower(trim((string) $validated['email']));

        User::create([
            'name' => trim((string) $validated['name']),
            'email' => $normalizedEmail,
            'role' => (string) $validated['role'],
            'password' => (string) $validated['password'],
            'email_verified_at' => now(),
        ]);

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
}
