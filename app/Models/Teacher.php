<?php

namespace App\Models;

use App\Support\IdentityDocument;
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

    /** Valores predefinidos para atributos não preenchidos explicitamente. */
    protected $attributes = [
        'document_type' => IdentityDocument::TYPE_BI,
    ];

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'name',
        'document_type',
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
     * Resolve o tipo de documento válido do formador (predefinição: `bi`).
     */
    public function resolvedDocumentType(): string
    {
        return IdentityDocument::resolveType($this->document_type);
    }

    /**
     * Devolve o rótulo legível do tipo de documento do formador.
     */
    public function documentTypeLabel(bool $short = false): string
    {
        return $short
            ? IdentityDocument::shortLabel($this->document_type)
            : IdentityDocument::label($this->document_type);
    }

    /**
     * Formata tipo e número do documento (ex.: "BI: 000123456LA042" ou "Passaporte: N1234567").
     */
    public function formattedDocument(): string
    {
        return IdentityDocument::format($this->document_type, $this->number_of_identify);
    }

    /**
     * Turmas associadas a este formador.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
