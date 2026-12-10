<?php

namespace App\Http\Requests\Room;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação da actualização de uma turma existente (`UpdateRoomRequest`).
 */
class UpdateRoomRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem actualizar turmas.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Regras de validação da turma, estado, horário e dias da semana.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'status' => ['required', Rule::in(['Aberta', 'Em curso', 'Concluída'])],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Noite'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => [
                'string',
                Rule::in([
                    'Segunda-feira',
                    'Terça-feira',
                    'Quarta-feira',
                    'Quinta-feira',
                    'Sexta-feira',
                    'Sábado',
                ]),
            ],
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
            'name.required' => 'Informe o nome da turma.',
            'name.min' => 'O nome da turma deve ter pelo menos 2 caracteres.',
            'course_id.required' => 'Seleccione o curso associado à turma.',
            'teacher_id.required' => 'Seleccione o formador responsável pela turma.',
            'classroom_id.required' => 'Seleccione a sala de aula para a turma.',
            'status.required' => 'Seleccione o estado da turma.',
            'shift.required' => 'Seleccione o turno da turma.',
            'start_time.required' => 'Informe a hora de início das aulas.',
            'end_time.required' => 'Informe a hora de término das aulas.',
            'end_time.after' => 'A hora de término deve ser posterior à hora de início.',
            'end_date.after_or_equal' => 'A data de fim deve ser igual ou posterior à data de início.',
            'days_of_week.required' => 'Seleccione pelo menos um dia da semana.',
            'days_of_week.min' => 'Seleccione pelo menos um dia da semana.',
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
            'name' => 'nome da turma',
            'course_id' => 'curso',
            'teacher_id' => 'formador',
            'classroom_id' => 'sala',
            'status' => 'estado',
            'shift' => 'turno',
            'start_time' => 'hora de início',
            'end_time' => 'hora de término',
            'start_date' => 'data de início',
            'end_date' => 'data de fim',
            'days_of_week' => 'dias da semana',
        ];
    }
}
