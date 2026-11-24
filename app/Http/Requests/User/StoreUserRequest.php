<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validação da criação interna de novos utilizadores pelo administrador (`StoreUserRequest`).
 */
class StoreUserRequest extends FormRequest
{
    /**
     * Apenas administradores podem criar novas contas.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManageUsers();
    }

    /**
     * Regras de validação.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'access_request_id' => ['nullable', 'integer', 'exists:access_requests,id'],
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
            'name.required' => 'Informe o nome completo do utilizador.',
            'name.min' => 'O nome deve ter pelo menos 3 caracteres.',
            'email.required' => 'Informe o endereço de email.',
            'email.email' => 'Informe um endereço de email válido.',
            'email.unique' => 'Este endereço de email já está atribuído a outro utilizador.',
            'role.required' => 'Seleccione o nível de acesso do utilizador.',
            'role.in' => 'Nível de acesso inválido.',
            'password.required' => 'Defina uma palavra-passe inicial.',
            'password.min' => 'A palavra-passe deve ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da palavra-passe não coincide.',
        ];
    }
}
