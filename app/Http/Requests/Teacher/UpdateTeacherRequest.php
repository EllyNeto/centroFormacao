<?php

namespace App\Http\Requests\Teacher;

use App\Models\Teacher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação da actualização de um formador existente (`UpdateTeacherRequest`).
 */
class UpdateTeacherRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem actualizar formadores.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Normaliza o BI (sem espaços e em maiúsculas) e o telefone (sem espaços ou traços).
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'number_of_identify' => strtoupper((string) preg_replace('/\s+/', '', trim((string) $this->input('number_of_identify')))),
            'phone' => (string) preg_replace('/[\s\-]+/', '', trim((string) $this->input('phone'))),
        ]);
    }

    /**
     * Regras de validação; só exige regex estrito de BI/telefone se estes valores forem alterados.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $teacherId = (int) $this->route('id');
        $teacher = Teacher::find($teacherId);

        $biRules = [
            'required',
            'string',
            'max:50',
            Rule::unique('teachers', 'number_of_identify')->ignore($teacherId),
        ];

        $existingBi = $teacher ? strtoupper((string) preg_replace('/\s+/', '', (string) $teacher->number_of_identify)) : '';
        if ($this->input('number_of_identify') !== $existingBi) {
            $biRules[] = 'regex:/^\d{9}[A-Z]{2}\d{3}$/';
        }

        $phoneRules = ['required', 'string', 'max:30'];
        $existingPhone = $teacher ? (string) preg_replace('/[\s\-]+/', '', (string) $teacher->phone) : '';
        if ($this->input('phone') !== $existingPhone) {
            $phoneRules[] = 'regex:/^(?:\+?244|00244)?9\d{8}$/';
        }

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'number_of_identify' => $biRules,
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('teachers', 'email')->ignore($teacherId),
            ],
            'gender' => ['required', Rule::in(['Masculino', 'Feminino'])],
            'specialization' => ['required', 'string', 'min:2', 'max:255'],
            'specialization_2' => ['nullable', 'string', 'min:2', 'max:255'],
            'specialization_3' => ['nullable', 'string', 'min:2', 'max:255'],
            'phone' => $phoneRules,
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
            'name.required' => 'Informe o nome completo do formador.',
            'name.min' => 'O nome do formador deve ter pelo menos 3 caracteres.',
            'number_of_identify.required' => 'Informe o número do Bilhete de Identidade.',
            'number_of_identify.regex' => 'O número do BI deve seguir o formato angolano (ex.: 007654321LA045).',
            'number_of_identify.unique' => 'Já existe outro formador cadastrado (ou arquivado) com este número de BI.',
            'email.required' => 'Informe o endereço de email do formador.',
            'email.email' => 'Informe um endereço de email válido.',
            'email.unique' => 'Já existe outro formador cadastrado (ou arquivado) com este endereço de email.',
            'gender.required' => 'Seleccione o género do formador.',
            'gender.in' => 'O género deve ser Masculino ou Feminino.',
            'specialization.required' => 'Informe a área de especialização do formador.',
            'specialization.min' => 'A especialização deve ter pelo menos 2 caracteres.',
            'specialization_2.min' => 'A 2.ª especialização deve ter pelo menos 2 caracteres.',
            'specialization_2.max' => 'A 2.ª especialização não pode ultrapassar 255 caracteres.',
            'specialization_3.min' => 'A 3.ª especialização deve ter pelo menos 2 caracteres.',
            'specialization_3.max' => 'A 3.ª especialização não pode ultrapassar 255 caracteres.',
            'phone.required' => 'Informe o número de telefone do formador.',
            'phone.regex' => 'O número de telefone deve ser um contacto angolano válido (ex.: 923123456 ou +244923123456).',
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
            'name' => 'nome completo',
            'number_of_identify' => 'número do BI',
            'email' => 'email',
            'gender' => 'género',
            'specialization' => 'especialização',
            'specialization_2' => '2.ª especialização',
            'specialization_3' => '3.ª especialização',
            'phone' => 'telefone',
            'image' => 'fotografia',
        ];
    }
}
