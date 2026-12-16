<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo de Registo de Auditoria e Actividade de Utilizadores (`ActivityLog`).
 *
 * Regista eventos de autenticação, gestão de contas/níveis RBAC e operações
 * críticas nos módulos académicos e financeiros de forma imutável (append-only).
 */
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    /** Desactiva a coluna `updated_at`, pois registos de auditoria são imutáveis. */
    public const UPDATED_AT = null;

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'activity_logs';

    /** Constantes oficiais de identificação dos módulos auditados. */
    public const MODULE_AUTH = 'Autenticação';

    public const MODULE_USERS = 'Utilizadores';

    public const MODULE_COURSES = 'Cursos';

    public const MODULE_CLASSROOMS = 'Salas de Aula';

    public const MODULE_TEACHERS = 'Formadores';

    public const MODULE_ROOMS = 'Turmas';

    public const MODULE_ENROLLMENTS = 'Inscrições';

    public const MODULE_REGISTRATIONS = 'Matrículas';

    public const MODULE_PAYMENTS = 'Pagamentos';

    /**
     * Lista oficial de módulos auditados para filtros na listagem.
     *
     * @var list<string>
     */
    public const MODULES = [
        self::MODULE_AUTH,
        self::MODULE_USERS,
        self::MODULE_COURSES,
        self::MODULE_CLASSROOMS,
        self::MODULE_TEACHERS,
        self::MODULE_ROOMS,
        self::MODULE_ENROLLMENTS,
        self::MODULE_REGISTRATIONS,
        self::MODULE_PAYMENTS,
    ];

    /**
     * Rótulos legíveis das acções registadas.
     *
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        'auth.login' => 'Início de Sessão',
        'auth.logout' => 'Fim de Sessão',
        'auth.password_reset' => 'Redefinição de Senha',
        'user.role_changed' => 'Alteração de Nível',
        'created' => 'Criação',
        'updated' => 'Actualização',
        'confirmed' => 'Confirmação',
        'annulled' => 'Anulação',
        'deleted' => 'Eliminação',
    ];

    /**
     * Campos permitidos para atribuição em massa.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action',
        'module',
        'subject_type',
        'subject_id',
        'subject_label',
        'description',
        'properties',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    /**
     * Conversões automáticas de tipos para metadados JSON e data de criação.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Utilizador que executou a acção (pode ser nulo se a conta tiver sido eliminada).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Filtra registos por módulo quando fornecido.
     */
    public function scopeForModule(Builder $query, string $module): Builder
    {
        return $query->where('module', $module);
    }

    /**
     * Filtra registos por utilizador autor quando fornecido.
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Nome do autor apresentado na listagem (preserva snapshot mesmo após eliminação da conta).
     */
    public function actorName(): string
    {
        return $this->user?->name ?? $this->user_name ?? 'Sistema';
    }

    /**
     * Rótulo legível do perfil do autor no momento do registo.
     */
    public function actorRoleLabel(): string
    {
        $role = $this->user?->role ?? $this->user_role;

        if (! $role) {
            return 'Sistema';
        }

        return User::ROLES[$role] ?? $role;
    }

    /**
     * Rótulo legível em Português para a acção registada.
     */
    public function actionLabel(): string
    {
        // Devolve directamente o rótulo caso exista mapeamento exacto da acção completa
        if (isset(self::ACTION_LABELS[$this->action])) {
            return self::ACTION_LABELS[$this->action];
        }

        // Caso contrário, extrai o sufixo após o ponto (ex: "course.created" -> "created")
        $suffix = str_contains($this->action, '.')
            ? substr($this->action, (int) strrpos($this->action, '.') + 1)
            : $this->action;

        return self::ACTION_LABELS[$suffix] ?? ucfirst($suffix);
    }

    /**
     * Classe de badge visual associada ao tipo de acção.
     */
    public function actionBadgeClass(): string
    {
        // Eventos positivos: início de sessão, criação e confirmação
        if ($this->action === 'auth.login' || str_ends_with($this->action, '.created') || str_ends_with($this->action, '.confirmed')) {
            return 'badge-success';
        }

        // Eventos informativos de segurança e alteração de perfil
        if ($this->action === 'auth.password_reset' || $this->action === 'user.role_changed') {
            return 'badge-info';
        }

        // Eventos de modificação/actualização de registos
        if (str_ends_with($this->action, '.updated')) {
            return 'badge-warning';
        }

        // Eventos destrutivos ou de anulação
        if (str_ends_with($this->action, '.deleted') || str_ends_with($this->action, '.annulled')) {
            return 'badge-danger';
        }

        return 'badge-secondary';
    }
}
