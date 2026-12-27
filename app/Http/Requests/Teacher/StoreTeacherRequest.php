<?php

namespace App\Http\Requests\Teacher;

use App\Support\IdentityDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação do cadastro de novo formador (`StoreTeacherRequest`).
 */
class StoreTeacherRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem cadastrar formadores.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Normaliza o tipo e número do documento (sem espaços e em maiúsculas) e o telefone.
     */
    protected function prepareForValidation(): void
    {
        $documentType = $this->has('document_type')
            ? IdentityDocument::normalizeType($this->input('document_type'))
            : IdentityDocument::TYPE_BI;

        $this->merge([
            'document_type' => $documentType,
            'number_of_identify' => IdentityDocument::normalizeNumber($this->input('number_of_identify')),
            'phone' => (string) preg_replace('/[\s\-]+/', '', trim((string) $this->input('phone'))),
        ]);
    }

    /**
     * Regras de validação dos dados do formador.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $documentType = (string) $this->input('document_type');

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'document_type' => ['required', 'string', Rule::in(IdentityDocument::keys())],
            'number_of_identify' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) use ($documentType): void {
                    if (! in_array($documentType, IdentityDocument::keys(), true)) {
                        return;
                    }

                    if (! IdentityDocument::isValidNumber($documentType, (string) $value)) {
                        $fail(IdentityDocument::validationMessageFor($documentType));
                    }
                },
                Rule::unique('teachers', 'number_of_identify'),
            ],
            'email' => ['required', 'email', 'max:255', Rule::unique('teachers', 'email')],
            'gender' => ['required', Rule::in(['Masculino', 'Feminino'])],
            'specialization' => ['required', 'string', 'min:2', 'max:255'],
            'specialization_2' => ['nullable', 'string', 'min:2', 'max:255'],
            'specialization_3' => ['nullable', 'string', 'min:2', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^(?:\+?244|00244)?9\d{8}$/'],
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
            'document_type.required' => 'Seleccione o tipo de documento de identificação.',
            'document_type.in' => 'Seleccione um tipo de documento de identificação válido.',
            'number_of_identify.required' => 'Informe o número do documento de identificação.',
            'number_of_identify.unique' => 'Já existe um formador cadastrado (ou arquivado) com este número de documento.',
            'email.required' => 'Informe o endereço de email do formador.',
            'email.email' => 'Informe um endereço de email válido.',
            'email.unique' => 'Já existe um formador cadastrado (ou arquivado) com este endereço de email.',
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
            'document_type' => 'tipo de documento',
            'number_of_identify' => 'número do documento',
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
