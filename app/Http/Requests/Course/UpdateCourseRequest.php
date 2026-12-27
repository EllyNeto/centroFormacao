<?php

namespace App\Http\Requests\Course;

use App\Models\Course;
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
     * Garante a unidade predefinida (`weeks`) quando não é enviada explicitamente.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('duration_unit')) {
            $this->merge([
                'duration_unit' => Course::DURATION_UNIT_WEEKS,
            ]);
        }
    }

    /**
     * Regras de validação (ignora o próprio curso na verificação de unicidade do nome).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $courseId = (int) $this->route('id');
        $maxDuration = $this->input('duration_unit') === Course::DURATION_UNIT_WEEKS
            ? Course::MAX_DURATION_WEEKS
            : 2000;

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('courses', 'name')->whereNull('deleted_at')->ignore($courseId),
            ],
            'area' => ['nullable', 'string', Rule::in(array_keys(Course::AREAS))],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration' => ['required', 'integer', 'min:1', "max:{$maxDuration}"],
            'duration_unit' => ['required', 'string', Rule::in(array_keys(Course::DURATION_UNITS))],
            'status' => ['required', 'boolean'],
            'value' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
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
            'area.in' => 'Seleccione uma área formativa válida.',
            'duration.required' => 'Informe a carga horária do curso.',
            'duration.integer' => 'A carga horária deve ser um número inteiro válido.',
            'duration.min' => 'A carga horária deve ser de pelo menos 1.',
            'duration.max' => $this->input('duration_unit') === Course::DURATION_UNIT_WEEKS
                ? 'Para durações superiores a '.Course::MAX_DURATION_WEEKS.' semanas, seleccione a unidade "Meses".'
                : 'A carga horária não pode exceder 2000 meses.',
            'duration_unit.required' => 'Seleccione a unidade de tempo da carga horária.',
            'duration_unit.in' => 'Seleccione uma unidade válida: semanas ou meses.',
            'status.required' => 'Seleccione o estado do curso.',
            'value.required' => 'Informe o valor da propina do curso.',
            'value.numeric' => 'O valor da propina deve ser um montante numérico válido.',
            'value.min' => 'O valor da propina não pode ser negativo.',
            'image.image' => 'O ficheiro seleccionado deve ser uma imagem válida.',
            'image.mimes' => 'A imagem do curso deve estar num dos formatos: JPG, JPEG, PNG ou WEBP.',
            'image.max' => 'A imagem do curso não pode exceder 4 MB.',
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
            'area' => 'área formativa',
            'description' => 'descrição',
            'duration' => 'carga horária',
            'duration_unit' => 'unidade da carga horária',
            'status' => 'estado',
            'value' => 'valor da propina',
            'image' => 'imagem ilustrativa do curso',
        ];
    }
}
