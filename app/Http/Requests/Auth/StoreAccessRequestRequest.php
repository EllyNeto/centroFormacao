<?php

namespace App\Http\Requests\Auth;

use App\Models\AccessRequest;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validação da solicitação de acesso ao administrador (`StoreAccessRequestRequest`).
 */
class StoreAccessRequestRequest extends FormRequest
{
    /**
     * Qualquer visitante sem conta pode solicitar acesso ao administrador.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regras base de validação do formulário.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'department_or_role' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Validações adicionais de negócio: impede duplicação de pedido pendente ou email já activo.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('email')) {
                    return;
                }

                $normalizedEmail = mb_strtolower(trim((string) $this->input('email')));

                if (User::where('email', $normalizedEmail)->exists()) {
                    $validator->errors()->add('email', 'Este email já possui acesso ao sistema. Utilize a página de login.');

                    return;
                }

                $hasPendingRequest = AccessRequest::where('email', $normalizedEmail)
                    ->where('status', AccessRequest::STATUS_PENDING)
                    ->exists();

                if ($hasPendingRequest) {
                    $validator->errors()->add('email', 'Já existe uma solicitação pendente para este email. Aguarde a aprovação do administrador.');
                }
            },
        ];
    }

    /**
     * Mensagens de validação em Português.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o seu nome completo.',
            'name.min' => 'O nome deve ter pelo menos 3 caracteres.',
            'email.required' => 'Informe o seu endereço de email.',
            'email.email' => 'Informe um endereço de email válido.',
            'message.max' => 'A mensagem não pode ultrapassar 500 caracteres.',
        ];
    }
}
