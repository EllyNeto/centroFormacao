<?php

namespace App\Http\Requests\Enrollment;

use App\Models\Course;
use App\Models\Enrollment;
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
     * Regras de validação dos dados pessoais e financeiros da inscrição.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'number_of_identify' => ['required', 'string', 'max:50', 'regex:/^\d{9}[A-Z]{2}\d{3}$/'],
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
     * Impede registar o mesmo BI duas vezes no mesmo curso (excepto se a anterior estiver cancelada).
     */
    private function validateNoDuplicateActiveEnrollment(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['number_of_identify', 'course_id'])) {
            return;
        }

        $duplicateExists = Enrollment::where('number_of_identify', $this->input('number_of_identify'))
            ->where('course_id', $this->integer('course_id'))
            ->where('status', '!=', 'Cancelado')
            ->exists();

        if ($duplicateExists) {
            $validator->errors()->add(
                'number_of_identify',
                'Já existe uma inscrição activa para este número de BI no curso seleccionado.'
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
            'number_of_identify.required' => 'Informe o número do Bilhete de Identidade.',
            'number_of_identify.regex' => 'O número do BI deve seguir o formato angolano (ex.: 007654321LA045).',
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
            'number_of_identify' => 'número do BI',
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
