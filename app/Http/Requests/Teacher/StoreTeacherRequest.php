<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'number_of_identify' => strtoupper((string) preg_replace('/\s+/', '', trim((string) $this->input('number_of_identify')))),
            'phone' => (string) preg_replace('/[\s\-]+/', '', trim((string) $this->input('phone'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'number_of_identify' => ['required', 'string', 'max:50', 'regex:/^\d{9}[A-Z]{2}\d{3}$/', Rule::unique('teachers', 'number_of_identify')],
            'email' => ['required', 'email', 'max:255', Rule::unique('teachers', 'email')],
            'gender' => ['required', Rule::in(['Masculino', 'Feminino'])],
            'specialization' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^(?:\+?244|00244)?9\d{8}$/'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'number_of_identify.regex' => 'O número do BI deve seguir o formato angolano (ex.: 007654321LA045).',
            'number_of_identify.unique' => 'Já existe um formador cadastrado (ou arquivado) com este número de BI.',
            'email.unique' => 'Já existe um formador cadastrado (ou arquivado) com este endereço de email.',
            'phone.regex' => 'O número de telefone deve ser um contacto angolano válido (ex.: 923123456 ou +244923123456).',
        ];
    }

    /**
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
            'phone' => 'telefone',
            'image' => 'fotografia',
        ];
    }
}
