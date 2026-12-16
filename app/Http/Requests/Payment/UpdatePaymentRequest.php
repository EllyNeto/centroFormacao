<?php

namespace App\Http\Requests\Payment;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação da actualização de um pagamento pendente (`UpdatePaymentRequest`).
 */
class UpdatePaymentRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem editar pagamentos pendentes.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Mantém o tipo de pagamento actual caso o formulário não o reenvie.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('payment_type')) {
            $payment = Payment::find((int) $this->route('id'));
            $this->merge(['payment_type' => $payment?->payment_type ?: Payment::TYPE_TUITION]);
        }
    }

    /**
     * Regras de validação da actualização do pagamento (ignora o próprio registo na referência única).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $paymentId = (int) $this->route('id');

        return [
            'payment_type' => ['required', 'string', Rule::in(Payment::TYPES)],
            'description' => [
                Rule::requiredIf($this->input('payment_type') === Payment::TYPE_OTHER),
                'nullable',
                'string',
                'max:255',
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'payment_method' => ['required', 'string', Rule::in(Payment::METHODS)],
            'payment_date' => ['required', 'date'],
            'reference' => ['required', 'string', 'max:60', Rule::unique('payments', 'reference')->ignore($paymentId)],
            'status' => ['required', Rule::in(Payment::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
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
            'payment_type.required' => 'Seleccione o tipo de pagamento.',
            'description.required' => 'Indique a descrição para o valor adicional.',
            'amount.required' => 'Informe o montante do pagamento.',
            'amount.numeric' => 'O montante do pagamento deve ser um valor numérico válido.',
            'amount.gt' => 'O montante do pagamento deve ser superior a zero.',
            'payment_method.required' => 'Seleccione o método de pagamento.',
            'payment_method.in' => 'O método de pagamento seleccionado não é permitido. Pagamentos em dinheiro não são aceites.',
            'payment_date.required' => 'Informe a data do pagamento.',
            'payment_date.date' => 'Informe uma data de pagamento válida.',
            'reference.required' => 'Informe a referência do pagamento.',
            'reference.unique' => 'Esta referência de pagamento já foi utilizada.',
            'status.required' => 'Seleccione o estado do pagamento.',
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
            'payment_type' => 'tipo de pagamento',
            'description' => 'descrição',
            'amount' => 'montante',
            'payment_method' => 'método de pagamento',
            'payment_date' => 'data do pagamento',
            'reference' => 'referência',
            'status' => 'estado',
            'notes' => 'observações',
        ];
    }
}
