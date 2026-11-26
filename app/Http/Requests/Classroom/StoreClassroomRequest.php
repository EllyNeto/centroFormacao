<?php

namespace App\Http\Requests\Classroom;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassroomRequest extends FormRequest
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
        return [
            'number_of_classroom' => ['required', 'integer', 'min:1', 'max:9999', 'unique:classrooms,number_of_classroom'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number_of_classroom.unique' => 'Já existe uma sala cadastrada (ou arquivada) com este número.',
            'capacity.min' => 'A capacidade da sala deve ser de pelo menos 1 lugar.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'number_of_classroom' => 'número da sala',
            'capacity' => 'capacidade',
            'description' => 'descrição',
        ];
    }
}
