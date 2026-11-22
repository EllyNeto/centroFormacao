<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Registration extends Model
{
    use SoftDeletes;

    protected $table = 'registrations';

    protected $fillable = [
        'enrollment_id',
        'room_id',
        'academic_year',
        'registration_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'registration_date' => 'date',
        'deleted_at' => 'datetime',
    ];

    /**
     * Candidato associado a esta matrícula.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * Turma atribuída a esta matrícula.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Código formatado da matrícula (ex: MAT-0001).
     */
    public function formattedCode(): string
    {
        return 'MAT-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Classe CSS do badge de estado da matrícula.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'Activa' => 'badge-success',
            'Concluída' => 'badge-info',
            'Trancada' => 'badge-warning',
            'Cancelada' => 'badge-danger',
            default => 'badge-secondary',
        };
    }
}
