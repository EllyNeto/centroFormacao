<?php

namespace App\Models;

use Database\Factories\ClassroomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de Sala Física (`Classroom`).
 *
 * Representa as salas de aula disponíveis no centro (número, capacidade e descrição).
 */
class Classroom extends Model
{
    /** @use HasFactory<ClassroomFactory> */
    use HasFactory, SoftDeletes;

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'classrooms';

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'number_of_classroom',
        'capacity',
        'description',
    ];

    /** Conversões automáticas de tipos para atributos da sala. */
    protected $casts = [
        'number_of_classroom' => 'integer',
        'capacity' => 'integer',
        'deleted_at' => 'datetime',
    ];

    /**
     * Turmas associadas a esta sala.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
