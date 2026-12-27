<?php

namespace App\Http\Requests\Site;

use App\Models\Course;
use App\Models\Enrollment;
use App\Support\IdentityDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validação da Pré-Inscrição Pública submetida pelo Site (`StorePublicEnrollmentRequest`).
 *
 * Normaliza o BI e o telefone angolanos, garante que o curso seleccionado está activo
 * e impede inscrições duplicadas activas para o mesmo BI no mesmo curso.
 */
class StorePublicEnrollmentRequest extends FormRequest
{
    /**
     * A pré-inscrição pelo site é pública para qualquer visitante.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza tipo/número do documento (maiúsculas sem espaços), telefone (sem espaços ou traços) e email.
     */
    protected function prepareForValidation(): void
    {
        $documentType = $this->has('document_type')
            ? IdentityDocument::normalizeType($this->input('document_type'))
            : IdentityDocument::TYPE_BI;

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'document_type' => $documentType,
            'number_of_identify' => IdentityDocument::normalizeNumber($this->input('number_of_identify')),
            'phone' => (string) preg_replace('/[\s\-]+/', '', trim((string) $this->input('phone'))),
        ]);
    }

    /**
     * Regras de validação dos campos da pré-inscrição pública.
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
            'course_id' => [
                'required',
                'integer',
                Rule::exists('courses', 'id')->where(fn ($query) => $query->where('status', true)->whereNull('deleted_at')),
            ],
            'shift' => ['required', Rule::in(Enrollment::SHIFTS)],
        ];
    }

    /**
     * Validações de negócio adicionais pós-regras.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['document_type', 'number_of_identify', 'course_id'])) {
                    return;
                }

                $courseIsActive = Course::where('id', $this->integer('course_id'))
                    ->where('status', true)
                    ->exists();

                if (! $courseIsActive) {
                    $validator->errors()->add('course_id', 'O curso seleccionado não se encontra disponível para inscrições.');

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
            },
        ];
    }

    /**
     * Mensagens de validação personalizadas em Português pré-AO90.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o seu nome completo.',
            'name.min' => 'O nome completo deve ter pelo menos 3 caracteres.',
            'document_type.required' => 'Seleccione o tipo de documento de identificação.',
            'document_type.in' => 'Seleccione um tipo de documento de identificação válido.',
            'number_of_identify.required' => 'Informe o número do documento de identificação.',
            'email.required' => 'Informe o seu endereço de email.',
            'email.email' => 'Informe um endereço de email válido.',
            'phone.required' => 'Informe o seu número de telefone.',
            'phone.regex' => 'Informe um número de telefone angolano válido (ex.: 923123456 ou +244923123456).',
            'gender.required' => 'Seleccione o género.',
            'gender.in' => 'O género seleccionado é inválido.',
            'course_id.required' => 'Seleccione o curso pretendido.',
            'course_id.exists' => 'O curso seleccionado não está disponível para pré-inscrição.',
            'shift.required' => 'Seleccione o turno pretendido.',
            'shift.in' => 'O turno seleccionado é inválido.',
        ];
    }
}
