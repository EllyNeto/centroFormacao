<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação do Formulário Público de Contactos do Site (`SendContactMessageRequest`).
 */
class SendContactMessageRequest extends FormRequest
{
    /**
     * O formulário de contactos é acessível a qualquer visitante do site.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza os campos de texto antes da validação.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('source') === 'home') {
            $this->errorBag = 'contact';
            $this->redirect = route('site.home').'#contactos';
        }

        $phone = trim((string) $this->input('phone', ''));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => $phone !== '' ? (string) preg_replace('/[\s\-]+/', '', $phone) : null,
            'subject' => trim((string) $this->input('subject')),
            'message' => trim((string) $this->input('message')),
        ]);
    }

    /**
     * Regras de validação dos dados de contacto.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * Mensagens de validação em Português pré-AO90.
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
            'subject.required' => 'Informe o assunto da mensagem.',
            'subject.min' => 'O assunto deve ter pelo menos 3 caracteres.',
            'message.required' => 'Escreva a sua mensagem antes de enviar.',
            'message.min' => 'A mensagem deve ter pelo menos 10 caracteres.',
        ];
    }
}
