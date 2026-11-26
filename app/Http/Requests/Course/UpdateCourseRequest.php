<?php

namespace App\Http\Requests\Course;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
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
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Já existe outro curso cadastrado com este nome.',
            'duration.min' => 'A carga horária deve ser de pelo menos 1 hora.',
            'value.min' => 'O valor da propina não pode ser negativo.',
        ];
    }

    /**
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
