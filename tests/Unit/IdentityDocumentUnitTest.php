<?php

namespace Tests\Unit;

use App\Support\IdentityDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IdentityDocumentUnitTest extends TestCase
{
    public function test_exposes_all_five_supported_document_types(): void
    {
        $this->assertSame([
            'bi',
            'passaporte',
            'cartao_residencia',
            'cedula_pessoal',
            'carta_conducao',
        ], IdentityDocument::keys());

        $this->assertSame('Bilhete de Identidade (BI)', IdentityDocument::label(IdentityDocument::TYPE_BI));
        $this->assertSame('BI', IdentityDocument::shortLabel(IdentityDocument::TYPE_BI));
        $this->assertSame('Passaporte', IdentityDocument::label(IdentityDocument::TYPE_PASSPORT));
        $this->assertSame('Cartão de Residência', IdentityDocument::label(IdentityDocument::TYPE_RESIDENCE_CARD));
        $this->assertSame('Cédula Pessoal', IdentityDocument::label(IdentityDocument::TYPE_PERSONAL_CERTIFICATE));
        $this->assertSame('Carta de Condução', IdentityDocument::label(IdentityDocument::TYPE_DRIVER_LICENSE));
    }

    public function test_resolves_missing_or_unknown_document_type_to_bi(): void
    {
        $this->assertSame(IdentityDocument::TYPE_BI, IdentityDocument::resolveType(null));
        $this->assertSame(IdentityDocument::TYPE_BI, IdentityDocument::resolveType(''));
        $this->assertSame(IdentityDocument::TYPE_BI, IdentityDocument::resolveType('desconhecido'));
        $this->assertSame(IdentityDocument::TYPE_PASSPORT, IdentityDocument::resolveType(' PASSAPORTE '));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function documentValidationProvider(): array
    {
        return [
            'bi valido' => [IdentityDocument::TYPE_BI, '007654321la045', true],
            'bi invalido' => [IdentityDocument::TYPE_BI, 'N1234567', false],
            'passaporte valido' => [IdentityDocument::TYPE_PASSPORT, 'n1234567', true],
            'passaporte sem digitos' => [IdentityDocument::TYPE_PASSPORT, 'ABCDEFGH', false],
            'cartao residencia valido' => [IdentityDocument::TYPE_RESIDENCE_CARD, 'CR00123456', true],
            'cartao residencia curto' => [IdentityDocument::TYPE_RESIDENCE_CARD, 'CR12', false],
            'cedula pessoal valida' => [IdentityDocument::TYPE_PERSONAL_CERTIFICATE, 'CP123456/2024', true],
            'cedula pessoal invalida' => [IdentityDocument::TYPE_PERSONAL_CERTIFICATE, 'TEXTO-INVALIDO', false],
            'carta conducao valida' => [IdentityDocument::TYPE_DRIVER_LICENSE, 'CC12345678', true],
            'carta conducao invalida' => [IdentityDocument::TYPE_DRIVER_LICENSE, 'SEM-NUMEROS', false],
        ];
    }

    #[DataProvider('documentValidationProvider')]
    public function test_validates_document_numbers_according_to_selected_type(string $type, string $number, bool $expected): void
    {
        $this->assertSame($expected, IdentityDocument::isValidNumber($type, $number));
    }

    public function test_validates_any_supported_document_number_and_formats_output(): void
    {
        $this->assertTrue(IdentityDocument::isValidAnyDocumentNumber('007654321LA045'));
        $this->assertTrue(IdentityDocument::isValidAnyDocumentNumber('N1234567'));
        $this->assertTrue(IdentityDocument::isValidAnyDocumentNumber('CR00123456'));
        $this->assertTrue(IdentityDocument::isValidAnyDocumentNumber('CP123456/2024'));
        $this->assertTrue(IdentityDocument::isValidAnyDocumentNumber('CC12345678'));
        $this->assertFalse(IdentityDocument::isValidAnyDocumentNumber('TEXTO-INVALIDO'));

        $this->assertSame('BI: 007654321LA045', IdentityDocument::format(IdentityDocument::TYPE_BI, '007654321LA045'));
        $this->assertSame('Passaporte: N1234567', IdentityDocument::format(IdentityDocument::TYPE_PASSPORT, 'N1234567'));
        $this->assertSame('-', IdentityDocument::format(IdentityDocument::TYPE_BI, ''));
    }
}
