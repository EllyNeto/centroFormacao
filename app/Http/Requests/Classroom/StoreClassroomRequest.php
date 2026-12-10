<?php

namespace App\Http\Requests\Classroom;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação da criação de uma nova sala física (`StoreClassroomRequest`).
 */
class StoreClassroomRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem cadastrar salas.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Regras de validação dos campos da sala.
     *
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
     * Mensagens de validação em Português apresentadas nos alertas do Laravel.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number_of_classroom.required' => 'Informe o número da sala.',
            'number_of_classroom.integer' => 'O número da sala deve ser um valor inteiro.',
            'number_of_classroom.min' => 'O número da sala deve ser igual ou superior a 1.',
            'number_of_classroom.unique' => 'Já existe uma sala cadastrada (ou arquivada) com este número.',
            'capacity.required' => 'Informe a capacidade da sala.',
            'capacity.integer' => 'A capacidade da sala deve ser um número inteiro.',
            'capacity.min' => 'A capacidade da sala deve ser de pelo menos 1 lugar.',
            'capacity.max' => 'A capacidade da sala não pode exceder 500 lugares.',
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
            'number_of_classroom' => 'número da sala',
            'capacity' => 'capacidade',
            'description' => 'descrição',
        ];
    }
}
