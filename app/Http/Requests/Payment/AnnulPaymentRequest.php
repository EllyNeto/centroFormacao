<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação da anulação de um pagamento com motivo obrigatório (`AnnulPaymentRequest`).
 */
class AnnulPaymentRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem anular pagamentos.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Regras de validação do motivo de anulação.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:1000'],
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
            'cancellation_reason.required' => 'Indique o motivo obrigatório para a anulação do pagamento.',
            'cancellation_reason.min' => 'O motivo da anulação deve ter pelo menos 5 caracteres.',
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
            'cancellation_reason' => 'motivo da anulação',
        ];
    }
}
