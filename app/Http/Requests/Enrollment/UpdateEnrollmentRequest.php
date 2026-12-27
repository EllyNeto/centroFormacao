<?php

namespace App\Http\Requests\Enrollment;

use App\Models\Course;
use App\Models\Enrollment;
use App\Support\IdentityDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validação da actualização de inscrição existente (`UpdateEnrollmentRequest`).
 *
 * Mantém compatibilidade com registos legados caso BI/telefone não sejam alterados,
 * evita inscrições activas duplicadas e restringe alterações financeiras ao Administrador.
 */
class UpdateEnrollmentRequest extends FormRequest
{
    /**
     * Apenas administradores e editores podem actualizar inscrições.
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
            : (Enrollment::find((int) $this->route('id'))?->resolvedDocumentType() ?? IdentityDocument::TYPE_BI);

        $this->merge([
            'document_type' => $documentType,
            'number_of_identify' => IdentityDocument::normalizeNumber($this->input('number_of_identify')),
            'phone' => (string) preg_replace('/[\s\-]+/', '', trim((string) $this->input('phone'))),
        ]);
    }

    /**
     * Regras de validação; só exige validação estrita do documento/telefone quando estes campos são alterados.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $enrollment = Enrollment::find((int) $this->route('id'));
        $documentType = (string) $this->input('document_type');

        $documentRules = ['required', 'string', 'max:50'];
        $existingNumber = $enrollment ? IdentityDocument::normalizeNumber($enrollment->number_of_identify) : '';
        $existingDocumentType = $enrollment ? $enrollment->resolvedDocumentType() : IdentityDocument::TYPE_BI;

        if ($this->input('number_of_identify') !== $existingNumber || $documentType !== $existingDocumentType) {
            $documentRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($documentType): void {
                if (! in_array($documentType, IdentityDocument::keys(), true)) {
                    return;
                }

                if (! IdentityDocument::isValidNumber($documentType, (string) $value)) {
                    $fail(IdentityDocument::validationMessageFor($documentType));
                }
            };
        }

        $phoneRules = ['required', 'string', 'max:30'];
        $existingPhone = $enrollment ? (string) preg_replace('/[\s\-]+/', '', (string) $enrollment->phone) : '';
        if ($this->input('phone') !== $existingPhone) {
            $phoneRules[] = 'regex:/^(?:\+?244|00244)?9\d{8}$/';
        }

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'document_type' => ['required', 'string', Rule::in(IdentityDocument::keys())],
            'number_of_identify' => $documentRules,
            'email' => ['required', 'email', 'max:255'],
            'phone' => $phoneRules,
            'gender' => ['nullable', Rule::in(Enrollment::GENDERS)],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Noite'])],
            'status' => ['required', Rule::in(['Pendente', 'Pago', 'Matriculado', 'Lista de Espera', 'Cancelado'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'course_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'discount_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Validações de negócio pós-regras: duplicidade de BI e permissões/limites financeiros.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $enrollment = Enrollment::with('course')->find((int) $this->route('id'));
                if (! $enrollment) {
                    return;
                }

                $this->validateNoDuplicateEnrollment($validator, $enrollment);
                $this->validateFinancialUpdate($validator, $enrollment);
            },
        ];
    }

    /**
     * Verifica se existe outra inscrição activa com o mesmo documento no curso seleccionado.
     */
    private function validateNoDuplicateEnrollment(Validator $validator, Enrollment $enrollment): void
    {
        if ($this->input('status') === 'Cancelado' || $validator->errors()->hasAny(['document_type', 'number_of_identify', 'course_id'])) {
            return;
        }

        $duplicateExists = Enrollment::where('id', '!=', $enrollment->id)
            ->where('document_type', $this->input('document_type'))
            ->where('number_of_identify', $this->input('number_of_identify'))
            ->where('course_id', $this->integer('course_id'))
            ->where('status', '!=', 'Cancelado')
            ->exists();

        if ($duplicateExists) {
            $validator->errors()->add(
                'number_of_identify',
                'Já existe outra inscrição activa para este documento no curso seleccionado.'
            );
        }
    }

    /**
     * Garante que apenas administradores alteram valor contratado/desconto e que o desconto não excede o valor.
     */
    private function validateFinancialUpdate(Validator $validator, Enrollment $enrollment): void
    {
        $currentFeeCents = $enrollment->courseValueCents();
        $currentDiscountCents = $enrollment->discountCents();

        $feeChanged = $this->filled('course_fee')
            && Enrollment::toCents($this->input('course_fee')) !== $currentFeeCents;
        $discountChanged = $this->has('discount_amount')
            && $this->input('discount_amount') !== null
            && $this->input('discount_amount') !== ''
            && Enrollment::toCents($this->input('discount_amount')) !== $currentDiscountCents;

        if (($feeChanged || $discountChanged) && ! $this->user()?->isAdmin()) {
            $field = $feeChanged ? 'course_fee' : 'discount_amount';
            $validator->errors()->add($field, 'Apenas o Administrador pode alterar o valor contratado ou o desconto.');

            return;
        }

        if ($validator->errors()->hasAny(['course_fee', 'discount_amount', 'course_id'])) {
            return;
        }

        $targetCourse = Course::find($this->integer('course_id'));
        $effectiveFeeCents = $this->filled('course_fee')
            ? Enrollment::toCents($this->input('course_fee'))
            : ($enrollment->course_fee !== null ? $currentFeeCents : Enrollment::toCents($targetCourse?->value ?? 0));

        $targetDiscountCents = $this->filled('discount_amount')
            ? Enrollment::toCents($this->input('discount_amount'))
            : $currentDiscountCents;

        if ($targetDiscountCents > $effectiveFeeCents) {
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
            'gender.in' => 'O género deve ser Masculino ou Feminino.',
            'course_id.required' => 'Seleccione o curso pretendido.',
            'course_id.exists' => 'O curso seleccionado não foi encontrado.',
            'shift.required' => 'Seleccione o turno pretendido.',
            'status.required' => 'Seleccione o estado da inscrição.',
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
            'status' => 'estado',
            'image' => 'fotografia',
            'course_fee' => 'valor contratado',
            'discount_amount' => 'desconto',
            'discount_reason' => 'motivo do desconto',
        ];
    }
}
