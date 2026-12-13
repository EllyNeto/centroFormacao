<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Modelo de Utilizador (`User`).
 *
 * Representa as contas internas autenticadas no sistema e os respectivos
 * níveis de acesso RBAC (`Administrador`, `Editor` e `Visualizador`).
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Constantes oficiais de perfis de acesso RBAC. */
    public const ROLE_ADMIN = 'admin';

    public const ROLE_EDITOR = 'editor';

    public const ROLE_VIEWER = 'viewer';

    /**
     * Mapeamento dos perfis RBAC para os seus rótulos legíveis.
     *
     * @var array<string, string>
     */
    public const ROLES = [
        self::ROLE_ADMIN => 'Administrador',
        self::ROLE_EDITOR => 'Editor',
        self::ROLE_VIEWER => 'Visualizador',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Verifica se o utilizador possui nível de Administrador.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Verifica se o utilizador possui nível de Editor.
     */
    public function isEditor(): bool
    {
        return $this->role === self::ROLE_EDITOR;
    }

    /**
     * Verifica se o utilizador possui nível de Visualizador (somente leitura).
     */
    public function isViewer(): bool
    {
        return $this->role === self::ROLE_VIEWER;
    }

    /**
     * Indica se o utilizador pode criar, editar, confirmar ou eliminar registos operacionais.
     */
    public function canEdit(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_EDITOR], true);
    }

    /**
     * Indica se o utilizador pode gerir contas de utilizadores.
     */
    public function canManageUsers(): bool
    {
        return $this->isAdmin();
    }

    /**
     * Rótulo legível em Português do nível de acesso.
     */
    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? self::ROLES[self::ROLE_VIEWER];
    }

    /**
     * Classe de badge associada ao nível de acesso.
     */
    public function roleBadgeClass(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'badge-primary',
            self::ROLE_EDITOR => 'badge-info',
            default => 'badge-secondary',
        };
    }

    /**
     * Registos de actividade executados por este utilizador.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
