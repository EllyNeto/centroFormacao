<?php

namespace App\Http\Requests\Enrollment;

use App\Models\Course;
use App\Models\Enrollment;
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
     * Normaliza o BI (sem espaços e em maiúsculas) e o telefone (sem espaços ou traços).
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'number_of_identify' => strtoupper((string) preg_replace('/\s+/', '', trim((string) $this->input('number_of_identify')))),
            'phone' => (string) preg_replace('/[\s\-]+/', '', trim((string) $this->input('phone'))),
        ]);
    }

    /**
     * Regras de validação; só exige regex estrito no BI/telefone quando estes campos são alterados.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $enrollment = Enrollment::find((int) $this->route('id'));

        $biRules = ['required', 'string', 'max:50'];
        $existingBi = $enrollment ? strtoupper((string) preg_replace('/\s+/', '', (string) $enrollment->number_of_identify)) : '';
        if ($this->input('number_of_identify') !== $existingBi) {
            $biRules[] = 'regex:/^\d{9}[A-Z]{2}\d{3}$/';
        }

        $phoneRules = ['required', 'string', 'max:30'];
        $existingPhone = $enrollment ? (string) preg_replace('/[\s\-]+/', '', (string) $enrollment->phone) : '';
        if ($this->input('phone') !== $existingPhone) {
            $phoneRules[] = 'regex:/^(?:\+?244|00244)?9\d{8}$/';
        }

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'number_of_identify' => $biRules,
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
     * Verifica se existe outra inscrição activa com o mesmo BI no curso seleccionado.
     */
    private function validateNoDuplicateEnrollment(Validator $validator, Enrollment $enrollment): void
    {
        if ($this->input('status') === 'Cancelado' || $validator->errors()->hasAny(['number_of_identify', 'course_id'])) {
            return;
        }

        $duplicateExists = Enrollment::where('id', '!=', $enrollment->id)
            ->where('number_of_identify', $this->input('number_of_identify'))
            ->where('course_id', $this->integer('course_id'))
            ->where('status', '!=', 'Cancelado')
            ->exists();

        if ($duplicateExists) {
            $validator->errors()->add(
                'number_of_identify',
                'Já existe outra inscrição activa para este número de BI no curso seleccionado.'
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
            'number_of_identify.required' => 'Informe o número do Bilhete de Identidade.',
            'number_of_identify.regex' => 'O número do BI deve seguir o formato angolano (ex.: 007654321LA045).',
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
            'number_of_identify' => 'número do BI',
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
