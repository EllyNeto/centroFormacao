<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de Turma (`Room`).
 *
 * Associa um curso, um formador e uma sala física num turno e horário definidos,
 * expondo cálculos de lotação ocupada, vagas disponíveis e percentagem de ocupação.
 */
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory, SoftDeletes;

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'rooms';

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'name',
        'course_id',
        'teacher_id',
        'classroom_id',
        'max_capacity',
        'status',
        'shift',
        'start_time',
        'end_time',
        'start_date',
        'end_date',
        'days_of_week',
    ];

    /** Conversões automáticas de tipos (datas, capacidade e dias da semana em JSON/array). */
    protected $casts = [
        'max_capacity' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'days_of_week' => 'array',
        'deleted_at' => 'datetime',
    ];

    /**
     * Curso associado a esta turma.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Formador responsável por esta turma.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * Sala física atribuída a esta turma.
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * Formandos matriculados nesta turma.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Todas as matrículas associadas a esta turma.
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Matrículas oficialmente confirmadas (Activa ou Concluída) nesta turma.
     *
     * Usada para gerar a lista nominal oficial de formandos e contabilizar alunos efectivos.
     */
    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class)
            ->whereIn('status', [Registration::STATUS_ACTIVE, Registration::STATUS_COMPLETED]);
    }

    /**
     * Matrículas ainda pendentes de confirmação de pagamento nesta turma.
     */
    public function pendingRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class)
            ->where('status', Registration::STATUS_PENDING);
    }

    /**
     * Número total de vagas ocupadas na turma.
     *
     * Dá prioridade a contagens pré-carregadas (`withCount`) para evitar consultas N+1.
     */
    public function occupiedSeats(): int
    {
        // Prioriza a contagem pré-carregada de formandos (`withCount('students')`)
        if (isset($this->attributes['students_count']) && (int) $this->attributes['students_count'] > 0) {
            return (int) $this->attributes['students_count'];
        }

        // Usa a colecção de formandos caso já esteja carregada em memória
        if ($this->relationLoaded('students')) {
            $studentsCount = $this->students->count();
            if ($studentsCount > 0) {
                return $studentsCount;
            }
        }

        // Em alternativa, utiliza a contagem pré-carregada de matrículas
        if (isset($this->attributes['registrations_count'])) {
            return (int) $this->attributes['registrations_count'];
        }

        // Por fim, conta directamente as matrículas já carregadas em memória
        if ($this->relationLoaded('registrations')) {
            return $this->registrations->count();
        }

        return 0;
    }

    /**
     * Número de vagas disponíveis na turma.
     */
    public function availableSeats(): int
    {
        return max(0, (int) $this->max_capacity - $this->occupiedSeats());
    }

    /**
     * Indica se a turma atingiu a lotação máxima.
     */
    public function isFull(): bool
    {
        return $this->availableSeats() <= 0;
    }

    /**
     * Percentagem de ocupação da turma (0 a 100).
     */
    public function occupancyPercentage(): int
    {
        if ((int) $this->max_capacity <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->occupiedSeats() / $this->max_capacity) * 100));
    }
}
