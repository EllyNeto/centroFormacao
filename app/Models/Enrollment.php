<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrollment extends Model
{
    use SoftDeletes;

    protected $table = 'enrollments';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'number_of_identify',
        'image',
        'shift',
        'status',
        'date',
        'course_id',
    ];

    protected $casts = [
        'date' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Curso escolhido nesta inscrição.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Matrículas associadas a esta inscrição.
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Código formatado da inscrição (ex: INS-0001).
     */
    public function formattedCode(): string
    {
        return 'INS-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Classe CSS do badge de estado.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'Pago' => 'badge-success',
            'Matriculado' => 'badge-info',
            'Lista de Espera' => 'badge-secondary',
            'Cancelado' => 'badge-danger',
            default => 'badge-warning',
        };
    }

    public function isPaid(): bool
    {
        return $this->status === 'Pago';
    }

    public function isEnrolled(): bool
    {
        return $this->status === 'Matriculado';
    }

    public function isWaitlist(): bool
    {
        return $this->status === 'Lista de Espera';
    }

    public function isCanceled(): bool
    {
        return $this->status === 'Cancelado';
    }
}
