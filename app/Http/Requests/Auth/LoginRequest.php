<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação do formulário de início de sessão (LoginRequest).
 */
class LoginRequest extends FormRequest
{
    /**
     * Qualquer visitante não autenticado pode submeter o pedido de login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regras de validação das credenciais.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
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
            'email.required' => 'Informe o endereço de email.',
            'email.email' => 'Informe um endereço de email válido.',
            'password.required' => 'Informe a sua palavra-passe.',
        ];
    }
}
