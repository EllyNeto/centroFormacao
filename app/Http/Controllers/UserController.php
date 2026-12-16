<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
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
     * Injecta o serviço de registo de actividades de auditoria.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Lista todos os utilizadores registados e o resumo por nível de acesso.
     */
    public function index(): View
    {
        // Pagina os utilizadores do mais recente para o mais antigo
        $users = User::query()
            ->latest('id')
            ->paginate(10);

        // Agrupa as contagens por nível de acesso para os cartões de estatísticas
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
        // Normaliza o nome e email e cria a conta já com verificação de email preenchida
        $validated = $request->validated();
        $normalizedEmail = mb_strtolower(trim((string) $validated['email']));

        $createdUser = User::create([
            'name' => trim((string) $validated['name']),
            'email' => $normalizedEmail,
            'role' => (string) $validated['role'],
            'password' => (string) $validated['password'],
            'email_verified_at' => now(),
        ]);

        // Regista a criação da conta e respectivo perfil na auditoria
        $this->activityLogger->log(
            action: 'user.created',
            module: ActivityLog::MODULE_USERS,
            description: "Criou o utilizador {$createdUser->name} ({$createdUser->email}) com o nível {$createdUser->roleLabel()}.",
            subject: $createdUser,
            subjectLabel: $createdUser->name,
            properties: ['role' => $createdUser->role],
        );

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

        // Impede que o administrador remova o próprio privilégio ou deixe o sistema sem administradores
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

        // Captura o estado anterior e monta os dados a actualizar (palavra-passe apenas se fornecida)
        $previousRole = $user->role;
        $previousRoleLabel = $user->roleLabel();
        $passwordChanged = ! empty($validated['password']);

        $payload = [
            'name' => trim((string) $validated['name']),
            'email' => mb_strtolower(trim((string) $validated['email'])),
            'role' => $nextRole,
        ];

        if ($passwordChanged) {
            $payload['password'] = (string) $validated['password'];
        }

        $user->update($payload);

        // Regista na auditoria diferenciando alteração de perfil de actualização simples
        $roleChanged = $previousRole !== $nextRole;
        $action = $roleChanged ? 'user.role_changed' : 'user.updated';
        $description = $roleChanged
            ? "Actualizou {$user->name} e alterou o nível de acesso de {$previousRoleLabel} para {$user->roleLabel()}."
            : "Actualizou os dados do utilizador {$user->name}.";

        $properties = ['password_changed' => $passwordChanged];
        if ($roleChanged) {
            $properties['old_role'] = $previousRole;
            $properties['new_role'] = $nextRole;
        }

        $this->activityLogger->log(
            action: $action,
            module: ActivityLog::MODULE_USERS,
            description: $description,
            subject: $user,
            subjectLabel: $user->name,
            properties: $properties,
        );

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

        // Bloqueia a eliminação da própria conta actualmente em sessão
        if ((int) Auth::id() === (int) $user->id) {
            return redirect()
                ->route('user.index')
                ->with('error', 'Não é possível eliminar a conta actualmente autenticada.');
        }

        // Garante que existe pelo menos um administrador activo no sistema
        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return redirect()
                ->route('user.index')
                ->with('error', 'O sistema deve manter pelo menos um Administrador activo.');
        }

        // Guarda snapshot dos dados do utilizador antes de o eliminar para registo de auditoria
        $deletedSnapshot = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];

        $user->delete();

        // Regista a eliminação na trilha de auditoria
        $this->activityLogger->log(
            action: 'user.deleted',
            module: ActivityLog::MODULE_USERS,
            description: "Eliminou o utilizador {$deletedSnapshot['name']} ({$deletedSnapshot['email']}).",
            subject: $user,
            subjectLabel: $deletedSnapshot['name'],
            properties: ['email' => $deletedSnapshot['email'], 'role' => $deletedSnapshot['role']],
        );

        return redirect()
            ->route('user.index')
            ->with('success', 'Utilizador eliminado com sucesso.');
    }
}
