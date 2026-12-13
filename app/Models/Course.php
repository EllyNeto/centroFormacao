<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de Curso (`Course`).
 *
 * Define o catálogo formativo do centro (nome, carga horária, valor da propina e estado)
 * e expõe relações com turmas, inscrições e matrículas usadas nos relatórios de adesão.
 */
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory, SoftDeletes;

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'courses';

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'name',
        'description',
        'duration',
        'status',
        'value',
    ];

    /** Conversões automáticas de tipos para atributos do modelo. */
    protected $casts = [
        'status' => 'boolean',
        'value' => 'decimal:2',
        'deleted_at' => 'datetime',
    ];

    /**
     * Turmas abertas/criadas para este curso.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /**
     * Inscrições (candidaturas) registadas para este curso.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Matrículas associadas a este curso por intermédio das inscrições.
     */
    public function registrations(): HasManyThrough
    {
        return $this->hasManyThrough(Registration::class, Enrollment::class);
    }
}
