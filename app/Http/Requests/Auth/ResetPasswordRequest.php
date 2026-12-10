<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validação da redefinição de palavra-passe com token (`ResetPasswordRequest`).
 */
class ResetPasswordRequest extends FormRequest
{
    /**
     * Qualquer visitante com token válido pode submeter a nova palavra-passe.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regras de validação da redefinição de palavra-passe.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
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
            'token.required' => 'Token de recuperação em falta ou inválido.',
            'email.required' => 'Informe o endereço de email da sua conta.',
            'email.email' => 'Informe um endereço de email válido.',
            'password.required' => 'Defina a nova palavra-passe.',
            'password.min' => 'A nova palavra-passe deve ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da nova palavra-passe não coincide.',
        ];
    }
}
