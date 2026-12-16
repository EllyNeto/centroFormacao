<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'user_name' => fn (array $attributes): string => User::find($attributes['user_id'])?->name ?? 'Sistema',
            'user_role' => fn (array $attributes): ?string => User::find($attributes['user_id'])?->role ?? User::ROLE_ADMIN,
            'action' => 'auth.login',
            'module' => ActivityLog::MODULE_AUTH,
            'subject_type' => null,
            'subject_id' => null,
            'subject_label' => null,
            'description' => 'Início de sessão efectuado no sistema.',
            'properties' => null,
            'ip_address' => fake()->ipv4(),
            'user_agent' => 'Mozilla/5.0 (Academia Test Agent)',
            'created_at' => now(),
        ];
    }

    /**
     * Associa o registo de auditoria a um utilizador específico com snapshot do nome e perfil.
     */
    public function byUser(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role,
        ]);
    }

    /**
     * Registo de início de sessão.
     */
    public function authLogin(?User $user = null): static
    {
        $factory = $this->state(fn (array $attributes): array => [
            'action' => 'auth.login',
            'module' => ActivityLog::MODULE_AUTH,
            'description' => 'Iniciou sessão no sistema.',
        ]);

        return $user !== null ? $factory->byUser($user) : $factory;
    }

    /**
     * Registo de encerramento de sessão.
     */
    public function authLogout(?User $user = null): static
    {
        $factory = $this->state(fn (array $attributes): array => [
            'action' => 'auth.logout',
            'module' => ActivityLog::MODULE_AUTH,
            'description' => 'Terminou a sessão no sistema.',
        ]);

        return $user !== null ? $factory->byUser($user) : $factory;
    }

    /**
     * Define acção, módulo, descrição e metadados adicionais do registo.
     *
     * @param  array<string, mixed>|null  $properties
     */
    public function forAction(
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        ?string $subjectLabel = null,
        ?array $properties = null,
    ): static {
        return $this->state(fn (array $attributes): array => [
            'action' => $action,
            'module' => $module,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subjectLabel,
            'description' => $description,
            'properties' => $properties,
        ]);
    }
}
