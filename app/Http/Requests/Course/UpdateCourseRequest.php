<?php

namespace App\Http\Requests\Course;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação da actualização de um curso existente (`UpdateCourseRequest`).
 */
class UpdateCourseRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem actualizar cursos.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Regras de validação (ignora o próprio curso na verificação de unicidade do nome).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $courseId = (int) $this->route('id');

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('courses', 'name')->whereNull('deleted_at')->ignore($courseId),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration' => ['required', 'integer', 'min:1', 'max:2000'],
            'status' => ['required', 'boolean'],
            'value' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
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
            'name.required' => 'Informe o nome do curso.',
            'name.min' => 'O nome do curso deve ter pelo menos 2 caracteres.',
            'name.unique' => 'Já existe outro curso cadastrado com este nome.',
            'duration.required' => 'Informe a carga horária do curso.',
            'duration.integer' => 'A carga horária deve ser um número inteiro em horas.',
            'duration.min' => 'A carga horária deve ser de pelo menos 1 hora.',
            'status.required' => 'Seleccione o estado do curso.',
            'value.required' => 'Informe o valor da propina do curso.',
            'value.numeric' => 'O valor da propina deve ser um montante numérico válido.',
            'value.min' => 'O valor da propina não pode ser negativo.',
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
            'name' => 'nome do curso',
            'description' => 'descrição',
            'duration' => 'carga horária',
            'status' => 'estado',
            'value' => 'valor da propina',
        ];
    }
}
