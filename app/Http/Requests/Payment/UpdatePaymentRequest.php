<?php

namespace App\Http\Requests\Payment;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('payment_type')) {
            $payment = Payment::find((int) $this->route('id'));
            $this->merge(['payment_type' => $payment?->payment_type ?: Payment::TYPE_TUITION]);
        }
    }

    /**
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
            'confirm_overpayment' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'Indique a descrição para o valor adicional.',
            'amount.gt' => 'O montante do pagamento deve ser superior a zero.',
            'reference.unique' => 'Esta referência de pagamento já foi utilizada.',
        ];
    }

    /**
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
