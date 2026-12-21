<?php

namespace App\Models;

use Database\Factories\TeacherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de Formador (`Teacher`).
 *
 * Representa os docentes/formadores do centro e as turmas que leccionam.
 */
class Teacher extends Model
{
    /** @use HasFactory<TeacherFactory> */
    use HasFactory, SoftDeletes;

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'teachers';

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'name',
        'number_of_identify',
        'email',
        'gender',
        'specialization',
        'specialization_2',
        'specialization_3',
        'phone',
        'image',
    ];

    /** Conversões automáticas de tipos para atributos do formador. */
    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    /**
     * Devolve todas as áreas de especialização preenchidas do formador.
     *
     * @return list<string>
     */
    public function specializations(): array
    {
        return array_values(array_filter(
            [$this->specialization, $this->specialization_2, $this->specialization_3],
            static fn (?string $value): bool => $value !== null && trim($value) !== '',
        ));
    }

    /**
     * Turmas associadas a este formador.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
