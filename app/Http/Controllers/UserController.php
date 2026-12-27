<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * Lista todos os utilizadores registados com filtros opcionais e o resumo por nível de acesso.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        // Carrega os utilizadores filtrados para a tabela unificada (paginação gerida pelo DataTables).
        $users = $query->get();

        // Agrupa as contagens globais por nível de acesso para os cartões de estatísticas.
        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $totalUsersCount = (int) $roleCounts->sum();
        $adminsCount = (int) ($roleCounts[User::ROLE_ADMIN] ?? 0);
        $editorsCount = (int) ($roleCounts[User::ROLE_EDITOR] ?? 0);
        $viewersCount = (int) ($roleCounts[User::ROLE_VIEWER] ?? 0);

        $roles = User::ROLES;

        return view('admin.user.list.index', [
            'users' => $users,
            'roles' => $roles,
            'search' => $filters['search'],
            'roleFilter' => $filters['role'],
            'totalUsersCount' => $totalUsersCount,
            'adminsCount' => $adminsCount,
            'editorsCount' => $editorsCount,
            'viewersCount' => $viewersCount,
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 dos utilizadores respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $users = $query->get();

        $totals = [
            'total' => $users->count(),
            'admins' => $users->where('role', User::ROLE_ADMIN)->count(),
            'editors' => $users->where('role', User::ROLE_EDITOR)->count(),
            'viewers' => $users->where('role', User::ROLE_VIEWER)->count(),
        ];

        $selectedRoleLabel = $filters['role'] !== ''
            ? (User::ROLES[$filters['role']] ?? $filters['role'])
            : 'Todos';

        return view('admin.user.report.print', compact(
            'users',
            'filters',
            'selectedRoleLabel',
            'totals',
        ));
    }

    /**
     * Exporta o relatório de utilizadores filtrados em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $users = $query->get();
        $filename = 'relatorio-utilizadores-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($users): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nome',
                'Email',
                'Nível de Acesso',
                'Criado Em',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($users as $user) {
                fputcsv($handle, [
                    $sanitizeCsv($user->name),
                    $sanitizeCsv($user->email),
                    $sanitizeCsv($user->roleLabel()),
                    $user->created_at ? $user->created_at->format('d/m/Y') : '-',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de utilizadores partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<User>, 1: array{search: string, role: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $rawRole = trim($request->string('role')->toString());
        $roleFilter = array_key_exists($rawRole, User::ROLES) ? $rawRole : '';

        $query = User::query()->latest('id');

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        if ($roleFilter !== '') {
            $query->where('role', $roleFilter);
        }

        return [$query, [
            'search' => $search,
            'role' => $roleFilter,
        ]];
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
