<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Definições, formatação e validação dos documentos de identificação suportados
 * no cadastro de inscritos (candidatos) e formadores.
 */
final class IdentityDocument
{
    /** Identificadores estáveis dos tipos de documento de identificação. */
    public const TYPE_BI = 'bi';

    public const TYPE_PASSPORT = 'passaporte';

    public const TYPE_RESIDENCE_CARD = 'cartao_residencia';

    public const TYPE_PERSONAL_CERTIFICATE = 'cedula_pessoal';

    public const TYPE_DRIVER_LICENSE = 'carta_conducao';

    /**
     * Tipos de documento apresentados nos selectores dos formulários.
     *
     * @var array<string, string>
     */
    public const TYPES = [
        self::TYPE_BI => 'Bilhete de Identidade (BI)',
        self::TYPE_PASSPORT => 'Passaporte',
        self::TYPE_RESIDENCE_CARD => 'Cartão de Residência',
        self::TYPE_PERSONAL_CERTIFICATE => 'Cédula Pessoal',
        self::TYPE_DRIVER_LICENSE => 'Carta de Condução',
    ];

    /**
     * Rótulos curtos usados em cabeçalhos, badges, comprovativos e listagens.
     *
     * @var array<string, string>
     */
    public const SHORT_LABELS = [
        self::TYPE_BI => 'BI',
        self::TYPE_PASSPORT => 'Passaporte',
        self::TYPE_RESIDENCE_CARD => 'Cartão de Residência',
        self::TYPE_PERSONAL_CERTIFICATE => 'Cédula Pessoal',
        self::TYPE_DRIVER_LICENSE => 'Carta de Condução',
    ];

    /**
     * Placeholders dinâmicos apresentados no campo de número conforme o tipo seleccionado.
     *
     * @var array<string, string>
     */
    public const PLACEHOLDERS = [
        self::TYPE_BI => 'Ex.: 007654321LA045',
        self::TYPE_PASSPORT => 'Ex.: N1234567',
        self::TYPE_RESIDENCE_CARD => 'Ex.: CR00123456',
        self::TYPE_PERSONAL_CERTIFICATE => 'Ex.: CP123456/2024',
        self::TYPE_DRIVER_LICENSE => 'Ex.: CC12345678',
    ];

    /**
     * Textos de ajuda apresentados abaixo do campo de documento conforme o tipo seleccionado.
     *
     * @var array<string, string>
     */
    public const HINTS = [
        self::TYPE_BI => 'Formato angolano (9 dígitos + 2 letras + 3 dígitos).',
        self::TYPE_PASSPORT => 'Número do passaporte (5 a 20 caracteres alfanuméricos).',
        self::TYPE_RESIDENCE_CARD => 'Número do Cartão de Residência (5 a 25 caracteres válidos).',
        self::TYPE_PERSONAL_CERTIFICATE => 'Número da Cédula Pessoal (4 a 25 caracteres válidos).',
        self::TYPE_DRIVER_LICENSE => 'Número da Carta de Condução (5 a 25 caracteres válidos).',
    ];

    /**
     * Expressões regulares de validação para cada tipo de documento (após normalização).
     *
     * @var array<string, string>
     */
    public const PATTERNS = [
        self::TYPE_BI => '/^\d{9}[A-Z]{2}\d{3}$/',
        self::TYPE_PASSPORT => '/^(?=.*\d)[A-Z0-9][A-Z0-9\-]{4,19}$/',
        self::TYPE_RESIDENCE_CARD => '/^(?=.*\d)[A-Z0-9][A-Z0-9\-\/]{4,24}$/',
        self::TYPE_PERSONAL_CERTIFICATE => '/^(?=.*\d)[A-Z0-9][A-Z0-9\-\/]{3,24}$/',
        self::TYPE_DRIVER_LICENSE => '/^(?=.*\d)[A-Z0-9][A-Z0-9\-\/]{4,24}$/',
    ];

    /**
     * Chaves válidas de tipos de documento.
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::TYPES);
    }

    /**
     * Normaliza o identificador do tipo de documento para comparação e validação.
     */
    public static function normalizeType(?string $type): string
    {
        return Str::lower(trim((string) $type));
    }

    /**
     * Resolve um tipo de documento válido, usando BI como predefinição segura.
     */
    public static function resolveType(?string $type): string
    {
        $normalized = self::normalizeType($type);

        if (array_key_exists($normalized, self::TYPES)) {
            return $normalized;
        }

        return self::TYPE_BI;
    }

    /**
     * Devolve o rótulo completo do tipo de documento.
     */
    public static function label(?string $type): string
    {
        $resolved = self::resolveType($type);

        return self::TYPES[$resolved];
    }

    /**
     * Devolve o rótulo curto do tipo de documento (ex.: "BI", "Passaporte").
     */
    public static function shortLabel(?string $type): string
    {
        $resolved = self::resolveType($type);

        return self::SHORT_LABELS[$resolved];
    }

    /**
     * Devolve o placeholder recomendado para o tipo de documento indicado.
     */
    public static function placeholderFor(?string $type): string
    {
        $resolved = self::resolveType($type);

        return self::PLACEHOLDERS[$resolved];
    }

    /**
     * Devolve o texto auxiliar recomendado para o tipo de documento indicado.
     */
    public static function hintFor(?string $type): string
    {
        $resolved = self::resolveType($type);

        return self::HINTS[$resolved];
    }

    /**
     * Normaliza o número do documento (remove espaços e converte para maiúsculas).
     */
    public static function normalizeNumber(?string $number): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', trim((string) $number)));
    }

    /**
     * Devolve a expressão regular de validação para o tipo de documento informado.
     */
    public static function patternFor(?string $type): string
    {
        $resolved = self::resolveType($type);

        return self::PATTERNS[$resolved];
    }

    /**
     * Verifica se o número do documento corresponde ao formato do tipo seleccionado.
     */
    public static function isValidNumber(?string $type, string $number): bool
    {
        $normalizedNumber = self::normalizeNumber($number);

        return preg_match(self::patternFor($type), $normalizedNumber) === 1;
    }

    /**
     * Verifica se o número é válido para pelo menos um dos tipos de documento suportados.
     */
    public static function isValidAnyDocumentNumber(string $number): bool
    {
        $normalizedNumber = self::normalizeNumber($number);

        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $normalizedNumber) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Devolve a mensagem de erro de formato adequada ao tipo de documento seleccionado.
     */
    public static function validationMessageFor(?string $type): string
    {
        return match (self::resolveType($type)) {
            self::TYPE_PASSPORT => 'O número do Passaporte deve conter entre 5 e 20 caracteres alfanuméricos (ex.: N1234567).',
            self::TYPE_RESIDENCE_CARD => 'O número do Cartão de Residência deve conter entre 5 e 25 caracteres válidos (ex.: CR00123456).',
            self::TYPE_PERSONAL_CERTIFICATE => 'O número da Cédula Pessoal deve conter entre 4 e 25 caracteres válidos (ex.: CP123456/2024).',
            self::TYPE_DRIVER_LICENSE => 'O número da Carta de Condução deve conter entre 5 e 25 caracteres válidos (ex.: CC12345678).',
            default => 'O número do BI deve seguir o formato angolano (ex.: 007654321LA045).',
        };
    }

    /**
     * Formata o documento para apresentação legível (ex.: "BI: 007654321LA045", "Passaporte: N1234567").
     */
    public static function format(?string $type, ?string $number): string
    {
        $value = trim((string) $number);

        if ($value === '') {
            return '-';
        }

        return self::shortLabel($type).': '.$value;
    }
}
