<?php

namespace App\Http\Requests\Site;

use App\Support\IdentityDocument;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação da Consulta Pública de Estado da Inscrição (`LookupPublicEnrollmentRequest`).
 *
 * Permite ao candidato consultar o estado da sua inscrição através de um campo único,
 * aceitando tanto o código oficial (`INS-XXXX`) como o número do Bilhete de Identidade.
 */
class LookupPublicEnrollmentRequest extends FormRequest
{
    /** Expressão regular para código de inscrição (ex.: INS-0001 ou 1). */
    public const CODE_PATTERN = '/^(?:INS-?)?\d{1,10}$/';

    /** Expressão regular para número de BI angolano (ex.: 007654321LA045). */
    public const BI_PATTERN = '/^\d{9}[A-Z]{2}\d{3}$/';

    /**
     * A consulta de estado é pública para qualquer candidato.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza o termo de pesquisa (maiúsculas e sem espaços) antes da validação.
     */
    protected function prepareForValidation(): void
    {
        $rawQuery = (string) $this->input('query', '');

        $this->merge([
            'query' => strtoupper((string) preg_replace('/\s+/', '', trim($rawQuery))),
        ]);
    }

    /**
     * Regras de validação do campo único de consulta (código ou número de documento).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'query' => [
                'required',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $term = (string) $value;
                    if (preg_match(self::CODE_PATTERN, $term) !== 1 && ! IdentityDocument::isValidAnyDocumentNumber($term)) {
                        $fail('Informe um código de inscrição válido (ex.: INS-0001) ou um número de documento válido (ex.: 007654321LA045 ou N1234567).');
                    }
                },
            ],
        ];
    }

    /**
     * Indica se o termo validado corresponde a um código de inscrição (`INS-XXXX`).
     */
    public function isCodeLookup(): bool
    {
        return preg_match(self::CODE_PATTERN, (string) $this->validated('query')) === 1;
    }

    /**
     * Extrai o identificador numérico da inscrição quando a consulta é feita por código.
     */
    public function enrollmentId(): ?int
    {
        if (! $this->isCodeLookup()) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $this->validated('query'));

        return $digits !== '' ? (int) $digits : null;
    }

    /**
     * Devolve o número do BI normalizado quando a consulta é feita por BI.
     */
    public function identityNumber(): ?string
    {
        if ($this->isCodeLookup()) {
            return null;
        }

        return (string) $this->validated('query');
    }

    /**
     * Mensagens de validação personalizadas em Português pré-AO90.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'query.required' => 'Informe o código da inscrição (ex.: INS-0001) ou o número do documento de identificação.',
        ];
    }
}
