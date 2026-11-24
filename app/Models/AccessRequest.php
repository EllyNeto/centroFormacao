<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de Solicitação de Acesso ao Sistema (`AccessRequest`).
 *
 * Regista os pedidos de credenciais submetidos a partir da página pública de login
 * para análise e aprovação pelo administrador.
 */
class AccessRequest extends Model
{
    public const STATUS_PENDING = 'Pendente';

    public const STATUS_APPROVED = 'Aprovado';

    public const STATUS_REJECTED = 'Rejeitado';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'department_or_role',
        'message',
        'status',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Classe de badge visual associada ao estado do pedido.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'badge-success',
            self::STATUS_REJECTED => 'badge-danger',
            default => 'badge-warning',
        };
    }
}
