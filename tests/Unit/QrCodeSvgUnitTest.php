<?php

namespace Tests\Unit;

use App\Support\QrCodeSvg;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Testes unitários do gerador autónomo de QR Code SVG (`QrCodeSvg`).
 */
class QrCodeSvgUnitTest extends TestCase
{
    public function test_it_encodes_a_valid_qr_matrix_with_finder_patterns_and_dark_module(): void
    {
        $url = 'https://centroformacao.ao/certificados/verificar/CERT-2026-482917?hash=A4F98C2E1B7D90E3';
        $matrix = QrCodeSvg::encodeMatrix($url);
        $dimension = count($matrix);

        // Dimensão válida de QR Code ISO/IEC 18004: 17 + 4*V (versão 1..10 => 21..57)
        $this->assertSame(1, ($dimension - 17) % 4 === 0 ? 1 : 0);
        $this->assertGreaterThanOrEqual(21, $dimension);
        $this->assertLessThanOrEqual(57, $dimension);

        // Matriz quadrada apenas com 0 e 1
        foreach ($matrix as $row) {
            $this->assertCount($dimension, $row);
            foreach ($row as $cell) {
                $this->assertContains($cell, [0, 1]);
            }
        }

        // Centro 3x3 escuro dos 3 padrões de localização (cantos sup-esq, sup-dir e inf-esq)
        $this->assertSame(1, $matrix[3][3]);
        $this->assertSame(1, $matrix[3][$dimension - 4]);
        $this->assertSame(1, $matrix[$dimension - 4][3]);

        // Módulo escuro fixo obrigatório da norma em (4*V + 9, 8) == (dimension - 8, 8)
        $this->assertSame(1, $matrix[$dimension - 8][8]);
    }

    public function test_it_renders_well_formed_svg_markup_with_expected_dimensions(): void
    {
        $svg = QrCodeSvg::render('https://centroformacao.ao/certificados/verificar/CERT-2026-100001?hash=ABCDEF0123456789', size: 128, quietZone: 4);

        $this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg"', $svg);
        $this->assertStringEndsWith('</svg>', $svg);
        $this->assertStringContainsString('width="128" height="128"', $svg);
        $this->assertStringContainsString('<path d="', $svg);
    }

    public function test_it_rejects_empty_payload(): void
    {
        $this->expectException(InvalidArgumentException::class);

        QrCodeSvg::render('');
    }
}
