<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação da Pesquisa Pública de Finalistas (`LookupPublicGraduateRequest`).
 *
 * Permite ao finalista pesquisar os seus certificados através de um campo único,
 * aceitando nome (mínimo 3 caracteres), número de estudante (`EST-AAAA-NNNN`),
 * código de matrícula/certificado (`MAT-...` / `CERT-...`) ou número do documento.
 */
class LookupPublicGraduateRequest extends FormRequest
{
    /**
     * A pesquisa de finalistas e certificados é pública.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Limpa espaços supérfluos preservando o texto para pesquisa por nome ou código.
     */
    protected function prepareForValidation(): void
    {
        $rawQuery = (string) $this->input('query', '');
        $normalized = trim((string) preg_replace('/\s+/', ' ', $rawQuery));

        $this->merge([
            'query' => $normalized,
        ]);
    }

    /**
     * Regras de validação do campo único de pesquisa.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'query' => ['required', 'string', 'min:3', 'max:100'],
        ];
    }

    /**
     * Devolve o termo validado em versão compacta (maiúsculas e sem espaços) para comparação com códigos e documentos.
     */
    public function normalizedCodeTerm(): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', (string) $this->validated('query')));
    }

    /**
     * Mensagens de validação em Português pré-AO90.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'query.required' => 'Informe o nome do finalista, o número de estudante, o código do certificado ou o número do documento.',
            'query.min' => 'Informe pelo menos 3 caracteres para pesquisar finalistas.',
            'query.max' => 'O termo de pesquisa não pode ultrapassar 100 caracteres.',
        ];
    }
}
