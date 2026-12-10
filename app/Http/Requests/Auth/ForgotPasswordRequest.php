<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação do pedido de link de recuperação de palavra-passe (`ForgotPasswordRequest`).
 */
class ForgotPasswordRequest extends FormRequest
{
    /**
     * Qualquer visitante pode solicitar a recuperação da palavra-passe.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regras de validação do pedido de recuperação.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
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
            'email.required' => 'Informe o endereço de email da sua conta.',
            'email.email' => 'Informe um endereço de email válido.',
        ];
    }
}
