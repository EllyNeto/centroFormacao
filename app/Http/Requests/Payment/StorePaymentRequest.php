<?php

namespace App\Http\Requests\Payment;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação do registo de novo pagamento (`StorePaymentRequest`).
 */
class StorePaymentRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem registar pagamentos.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Define `Propina do Curso` como tipo predefinido quando não enviado.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('payment_type')) {
            $this->merge(['payment_type' => Payment::TYPE_TUITION]);
        }
    }

    /**
     * Regras de validação dos campos do pagamento.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enrollment_id' => ['required', 'integer', 'exists:enrollments,id'],
            'registration_id' => ['nullable', 'integer', 'exists:registrations,id'],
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
            'status' => ['required', Rule::in([Payment::STATUS_PENDING, Payment::STATUS_CONFIRMED])],
            'reference' => ['nullable', 'string', 'max:60', Rule::unique('payments', 'reference')],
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
            'enrollment_id.required' => 'Seleccione a inscrição do candidato.',
            'enrollment_id.exists' => 'A inscrição seleccionada não foi encontrada.',
            'payment_type.required' => 'Seleccione o tipo de pagamento.',
            'description.required' => 'Indique a descrição para o valor adicional.',
            'amount.required' => 'Informe o montante do pagamento.',
            'amount.numeric' => 'O montante do pagamento deve ser um valor numérico válido.',
            'amount.gt' => 'O montante do pagamento deve ser superior a zero.',
            'payment_method.required' => 'Seleccione o método de pagamento.',
            'payment_method.in' => 'O método de pagamento seleccionado não é permitido. Pagamentos em dinheiro não são aceites.',
            'payment_date.required' => 'Informe a data do pagamento.',
            'payment_date.date' => 'Informe uma data de pagamento válida.',
            'status.required' => 'Seleccione o estado do pagamento.',
            'reference.unique' => 'Esta referência de pagamento já foi utilizada.',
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
            'enrollment_id' => 'inscrição do candidato',
            'registration_id' => 'matrícula',
            'payment_type' => 'tipo de pagamento',
            'description' => 'descrição',
            'amount' => 'montante',
            'payment_method' => 'método de pagamento',
            'payment_date' => 'data do pagamento',
            'status' => 'estado',
            'reference' => 'referência',
            'notes' => 'observações',
        ];
    }
}
