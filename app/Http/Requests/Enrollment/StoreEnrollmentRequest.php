<?php

namespace App\Http\Requests\Enrollment;

use App\Models\Course;
use App\Models\Enrollment;
use App\Support\IdentityDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validação do registo de nova inscrição/candidatura (`StoreEnrollmentRequest`).
 *
 * Normaliza BI e telefone, impede duplicação activa no mesmo curso e restringe
 * a definição de valor contratado personalizado ou desconto ao perfil Administrador.
 */
class StoreEnrollmentRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem registar inscrições.
     */
    public function authorize(): bool
    {
        return $this->user()?->canEdit() ?? false;
    }

    /**
     * Normaliza o tipo e número do documento (sem espaços e em maiúsculas) e o telefone.
     */
    protected function prepareForValidation(): void
    {
        $documentType = $this->has('document_type')
            ? IdentityDocument::normalizeType($this->input('document_type'))
            : IdentityDocument::TYPE_BI;

        $this->merge([
            'document_type' => $documentType,
            'number_of_identify' => IdentityDocument::normalizeNumber($this->input('number_of_identify')),
            'phone' => (string) preg_replace('/[\s\-]+/', '', trim((string) $this->input('phone'))),
        ]);
    }

    /**
     * Regras de validação dos dados pessoais e financeiros da inscrição.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $documentType = (string) $this->input('document_type');

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'document_type' => ['required', 'string', Rule::in(IdentityDocument::keys())],
            'number_of_identify' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) use ($documentType): void {
                    if (! in_array($documentType, IdentityDocument::keys(), true)) {
                        return;
                    }

                    if (! IdentityDocument::isValidNumber($documentType, (string) $value)) {
                        $fail(IdentityDocument::validationMessageFor($documentType));
                    }
                },
            ],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^(?:\+?244|00244)?9\d{8}$/'],
            'gender' => ['required', Rule::in(Enrollment::GENDERS)],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Noite'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'course_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Validações de negócio pós-regras: duplicidade de BI no curso e permissão/limite de desconto.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateNoDuplicateActiveEnrollment($validator);
                $this->validateFinancialPermissionsAndDiscount($validator);
            },
        ];
    }

    /**
     * Impede registar o mesmo documento duas vezes no mesmo curso (excepto se a anterior estiver cancelada).
     */
    private function validateNoDuplicateActiveEnrollment(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['document_type', 'number_of_identify', 'course_id'])) {
            return;
        }

        $duplicateExists = Enrollment::where('document_type', $this->input('document_type'))
            ->where('number_of_identify', $this->input('number_of_identify'))
            ->where('course_id', $this->integer('course_id'))
            ->where('status', '!=', 'Cancelado')
            ->exists();

        if ($duplicateExists) {
            $validator->errors()->add(
                'number_of_identify',
                'Já existe uma inscrição activa para este documento no curso seleccionado.'
            );
        }
    }

    /**
     * Restringe alterações de propina/desconto a administradores e valida que o desconto não excede o curso.
     */
    private function validateFinancialPermissionsAndDiscount(Validator $validator): void
    {
        $hasCustomFee = $this->filled('course_fee');
        $hasDiscount = $this->filled('discount_amount') && Enrollment::toCents($this->input('discount_amount')) > 0;

        if (($hasCustomFee || $hasDiscount) && ! $this->user()?->isAdmin()) {
            $field = $hasCustomFee ? 'course_fee' : 'discount_amount';
            $validator->errors()->add($field, 'Apenas o Administrador pode alterar o valor contratado ou aplicar descontos.');

            return;
        }

        if (! $hasDiscount || $validator->errors()->hasAny(['course_id', 'course_fee', 'discount_amount'])) {
            return;
        }

        $course = Course::find($this->integer('course_id'));
        $effectiveFeeCents = $hasCustomFee
            ? Enrollment::toCents($this->input('course_fee'))
            : Enrollment::toCents($course?->value ?? 0);

        if (Enrollment::toCents($this->input('discount_amount')) > $effectiveFeeCents) {
            $validator->errors()->add(
                'discount_amount',
                'O desconto não pode ser superior ao valor contratado do curso.'
            );
        }
    }

    /**
     * Mensagens de validação em Português apresentadas nos alertas do Laravel.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome completo do candidato.',
            'name.min' => 'O nome completo deve ter pelo menos 3 caracteres.',
            'document_type.required' => 'Seleccione o tipo de documento de identificação.',
            'document_type.in' => 'Seleccione um tipo de documento de identificação válido.',
            'number_of_identify.required' => 'Informe o número do documento de identificação.',
            'email.required' => 'Informe o endereço de email do candidato.',
            'email.email' => 'Informe um endereço de email válido.',
            'phone.required' => 'Informe o número de telefone do candidato.',
            'phone.regex' => 'O número de telefone deve ser um contacto angolano válido (ex.: 923123456 ou +244923123456).',
            'gender.required' => 'Seleccione o género do formando.',
            'gender.in' => 'O género deve ser Masculino ou Feminino.',
            'course_id.required' => 'Seleccione o curso pretendido.',
            'course_id.exists' => 'O curso seleccionado não foi encontrado.',
            'shift.required' => 'Seleccione o turno pretendido.',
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
            'name' => 'nome completo',
            'document_type' => 'tipo de documento',
            'number_of_identify' => 'número do documento',
            'email' => 'email',
            'phone' => 'telefone',
            'gender' => 'género',
            'course_id' => 'curso',
            'shift' => 'turno',
            'image' => 'fotografia',
            'course_fee' => 'valor contratado',
            'discount_amount' => 'desconto',
            'discount_reason' => 'motivo do desconto',
        ];
    }
}
