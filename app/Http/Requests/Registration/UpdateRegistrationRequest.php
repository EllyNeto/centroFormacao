<?php

namespace App\Http\Requests\Registration;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação da actualização de uma matrícula existente (`UpdateRegistrationRequest`).
 */
class UpdateRegistrationRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem actualizar matrículas.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Regras de validação da matrícula.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'academic_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}(?:\/\d{4})?$/'],
            'registration_date' => ['required', 'date'],
            'status' => ['required', Rule::in(Registration::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Mensagens de validação em Português apresentadas nos alertas do Laravel.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'enrollment_id.required' => 'Seleccione a inscrição do candidato.',
            'enrollment_id.exists' => 'A inscrição seleccionada não foi encontrada.',
            'room_id.required' => 'Cadastre uma turma primeiro.',
            'room_id.exists' => 'Cadastre uma turma primeiro.',
            'academic_year.required' => 'Informe o ano lectivo.',
            'academic_year.regex' => 'O ano lectivo deve estar no formato AAAA ou AAAA/AAAA (ex.: 2026 ou 2026/2027).',
            'registration_date.required' => 'Informe a data da matrícula.',
            'registration_date.date' => 'Informe uma data de matrícula válida.',
            'status.required' => 'Seleccione o estado da matrícula.',
        ];
    }

    /**
     * Nomes legíveis dos atributos para as mensagens do Laravel.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'enrollment_id' => 'inscrição',
            'room_id' => 'turma',
            'academic_year' => 'ano lectivo',
            'registration_date' => 'data da matrícula',
            'status' => 'estado',
            'notes' => 'observações',
        ];
    }
}
