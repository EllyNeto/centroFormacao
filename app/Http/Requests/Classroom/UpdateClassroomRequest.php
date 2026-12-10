<?php

namespace App\Http\Requests\Classroom;

use App\Models\Classroom;
use App\Models\Registration;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validação da actualização de uma sala física (`UpdateClassroomRequest`).
 *
 * Impede reduzir a capacidade para um valor inferior à ocupação actual de qualquer turma na sala.
 */
class UpdateClassroomRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem editar salas.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Regras de validação da sala (ignora a própria sala na unicidade do número).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $classroomId = (int) $this->route('id');

        return [
            'number_of_classroom' => [
                'required',
                'integer',
                'min:1',
                'max:9999',
                Rule::unique('classrooms', 'number_of_classroom')->ignore($classroomId),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Validações adicionais após as regras base: garante que a nova capacidade comporta as turmas existentes.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('capacity')) {
                    return;
                }

                if (! class_exists(Room::class) || ! Schema::hasTable('rooms')) {
                    return;
                }

                $classroom = Classroom::find((int) $this->route('id'));
                if (! $classroom) {
                    return;
                }

                $maxOccupied = (int) $classroom->rooms()
                    ->withCount([
                        'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
                    ])
                    ->get()
                    ->max('registrations_count');

                $newCapacity = $this->integer('capacity');
                if ($newCapacity < $maxOccupied) {
                    $validator->errors()->add(
                        'capacity',
                        "Não é possível reduzir a capacidade para {$newCapacity} lugar(es): existe uma turma nesta sala com {$maxOccupied} formando(s) matriculado(s)."
                    );
                }
            },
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
            'number_of_classroom.unique' => 'Já existe outra sala cadastrada (ou arquivada) com este número.',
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
