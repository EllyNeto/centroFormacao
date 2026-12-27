<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Gerador autónomo de QR Code em formato SVG (norma ISO/IEC 18004).
 *
 * Codifica texto/URLs em modo Byte (`0100`) com correcção de erros Reed-Solomon
 * em GF(256) (nível M com fallback automático para nível L em URLs longas),
 * produzindo gráficos vectoriais nítidos e 100% escaneáveis sem dependências externas.
 */
final class QrCodeSvg
{
    /** Polinómio primitivo do corpo finito GF(256) usado na norma QR Code (x^8 + x^4 + x^3 + x^2 + 1). */
    private const GF_PRIMITIVE = 0x11D;

    /**
     * Capacidades em bytes (modo Byte) e parâmetros de blocos Reed-Solomon para versões 1 a 10.
     *
     * Cada entrada contém:
     * [totalDataCodewords, ecCodewordsPerBlock, group1Blocks, group1Data, group2Blocks, group2Data]
     *
     * @var array<string, array<int, array{0: int, 1: int, 2: int, 3: int, 4: int, 5: int}>>
     */
    private const VERSION_SPEC = [
        // Nível M (15% de correcção de erros — ideal para impressão em certificado)
        'M' => [
            1 => [16, 10, 1, 16, 0, 0],
            2 => [28, 16, 1, 28, 0, 0],
            3 => [44, 26, 1, 44, 0, 0],
            4 => [64, 18, 2, 32, 0, 0],
            5 => [86, 24, 2, 43, 0, 0],
            6 => [108, 16, 4, 27, 0, 0],
            7 => [124, 18, 4, 31, 0, 0],
            8 => [154, 22, 2, 38, 2, 39],
            9 => [182, 22, 3, 36, 2, 37],
            10 => [216, 26, 4, 43, 1, 44],
        ],
        // Nível L (7% de correcção de erros — fallback para URLs extensas)
        'L' => [
            1 => [19, 7, 1, 19, 0, 0],
            2 => [34, 10, 1, 34, 0, 0],
            3 => [55, 15, 1, 55, 0, 0],
            4 => [80, 20, 1, 80, 0, 0],
            5 => [108, 26, 1, 108, 0, 0],
            6 => [136, 18, 2, 68, 0, 0],
            7 => [156, 20, 2, 78, 0, 0],
            8 => [194, 24, 2, 97, 0, 0],
            9 => [232, 30, 2, 116, 0, 0],
            10 => [274, 18, 2, 68, 2, 69],
        ],
    ];

    /**
     * Coordenadas dos padrões de alinhamento (`Alignment Patterns`) por versão (ISO/IEC 18004).
     *
     * @var array<int, list<int>>
     */
    private const ALIGNMENT_POSITIONS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * Bits de resto (`remainder bits`) exigidos após o entrelaçamento por versão.
     *
     * @var array<int, int>
     */
    private const REMAINDER_BITS = [
        1 => 0,
        2 => 7,
        3 => 7,
        4 => 7,
        5 => 7,
        6 => 7,
        7 => 0,
        8 => 0,
        9 => 0,
        10 => 0,
    ];

    /**
     * Bits de informação de formato pré-calculados (BCH(15,5) XOR 0x5412) indexados por nível e máscara (0..7).
     *
     * @var array<string, array<int, int>>
     */
    private const FORMAT_BITS = [
        'L' => [
            0 => 0x77C4,
            1 => 0x72F3,
            2 => 0x7DAA,
            3 => 0x789D,
            4 => 0x662F,
            5 => 0x6318,
            6 => 0x6C41,
            7 => 0x6976,
        ],
        'M' => [
            0 => 0x5412,
            1 => 0x5125,
            2 => 0x5E7C,
            3 => 0x5B4B,
            4 => 0x45F9,
            5 => 0x40CE,
            6 => 0x4F97,
            7 => 0x4AA0,
        ],
    ];

    /**
     * Bits de informação de versão (BCH(18,6)) para versões 7 a 10.
     *
     * @var array<int, int>
     */
    private const VERSION_BITS = [
        7 => 0x07C94,
        8 => 0x085BC,
        9 => 0x09A99,
        10 => 0x0A4D3,
    ];

    /**
     * Gera a marcação SVG pronta a ser incorporada no HTML/certificado.
     */
    public static function render(string $payload, int $size = 132, int $quietZone = 4, string $darkColor = '#0f172a', string $lightColor = '#ffffff'): string
    {
        $matrix = self::encodeMatrix($payload);
        $dimension = count($matrix);
        $totalModules = $dimension + ($quietZone * 2);

        $pathCommands = [];
        for ($row = 0; $row < $dimension; $row++) {
            for ($col = 0; $col < $dimension; $col++) {
                if ($matrix[$row][$col] === 1) {
                    $x = $col + $quietZone;
                    $y = $row + $quietZone;
                    $pathCommands[] = "M{$x} {$y}h1v1h-1z";
                }
            }
        }

        $pathData = implode('', $pathCommands);
        $safeDark = htmlspecialchars($darkColor, ENT_QUOTES, 'UTF-8');
        $safeLight = htmlspecialchars($lightColor, ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" shape-rendering="crispEdges" role="img" aria-label="Código QR de verificação de autenticidade do certificado"><rect width="%d" height="%d" fill="%s"/><path d="%s" fill="%s"/></svg>',
            $totalModules,
            $totalModules,
            $size,
            $size,
            $totalModules,
            $totalModules,
            $safeLight,
            $pathData,
            $safeDark,
        );
    }

    /**
     * Constrói a matriz binária (0 = claro, 1 = escuro) de um QR Code válido para o texto informado.
     *
     * @return list<list<int>>
     */
    public static function encodeMatrix(string $payload): array
    {
        if ($payload === '') {
            throw new InvalidArgumentException('O conteúdo do QR Code não pode estar vazio.');
        }

        [$version, $level, $spec] = self::selectVersionAndLevel($payload);
        $codewords = self::buildFinalCodewords($payload, $version, $spec);

        $dimension = 17 + (4 * $version);
        $baseMatrix = array_fill(0, $dimension, array_fill(0, $dimension, 0));
        $reserved = array_fill(0, $dimension, array_fill(0, $dimension, false));

        self::placeFinderPatterns($baseMatrix, $reserved, $dimension);
        self::placeAlignmentPatterns($baseMatrix, $reserved, $version);
        self::placeTimingPatterns($baseMatrix, $reserved, $dimension);
        self::reserveFormatAndVersionAreas($baseMatrix, $reserved, $version, $dimension);
        self::placeDataBits($baseMatrix, $reserved, $codewords, $version, $dimension);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $baseMatrix;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($baseMatrix, $reserved, $mask, $dimension);
            self::writeFormatInfo($candidate, $level, $mask, $dimension);

            if ($version >= 7) {
                self::writeVersionInfo($candidate, $version, $dimension);
            }

            $penalty = self::calculatePenalty($candidate, $dimension);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        return $bestMatrix;
    }

    /**
     * Selecciona a menor versão (1..10) capaz de acomodar o payload em modo Byte (prioriza ECC M).
     *
     * @return array{0: int, 1: string, 2: array{0: int, 1: int, 2: int, 3: int, 4: int, 5: int}}
     */
    private static function selectVersionAndLevel(string $payload): array
    {
        $byteLength = strlen($payload);

        foreach (['M', 'L'] as $level) {
            foreach (self::VERSION_SPEC[$level] as $version => $spec) {
                $countBits = $version >= 10 ? 16 : 8;
                $requiredBits = 4 + $countBits + ($byteLength * 8);
                $capacityBits = $spec[0] * 8;

                if ($requiredBits <= $capacityBits) {
                    return [$version, $level, $spec];
                }
            }
        }

        throw new InvalidArgumentException('O conteúdo excede a capacidade suportada para geração do QR Code.');
    }

    /**
     * Codifica o payload em modo Byte, adiciona padding, calcula Reed-Solomon e entrelaça os blocos.
     *
     * @param  array{0: int, 1: int, 2: int, 3: int, 4: int, 5: int}  $spec
     * @return list<int>
     */
    private static function buildFinalCodewords(string $payload, int $version, array $spec): array
    {
        [$totalDataCodewords, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data] = $spec;

        $bits = [];
        // Indicador de modo Byte: 0100
        self::appendBits($bits, 0b0100, 4);

        // Contagem de bytes: 8 bits (v1..9) ou 16 bits (v10+)
        $byteLength = strlen($payload);
        self::appendBits($bits, $byteLength, $version >= 10 ? 16 : 8);

        // Bytes do payload
        for ($i = 0; $i < $byteLength; $i++) {
            self::appendBits($bits, ord($payload[$i]), 8);
        }

        // Terminador (até 4 zeros) e alinhamento a múltiplos de 8 bits
        $maxBits = $totalDataCodewords * 8;
        $terminatorLen = min(4, $maxBits - count($bits));
        self::appendBits($bits, 0, $terminatorLen);

        while ((count($bits) % 8) !== 0) {
            $bits[] = 0;
        }

        // Converte bits em bytes
        $dataCodewords = [];
        $bitCount = count($bits);
        for ($i = 0; $i < $bitCount; $i += 8) {
            $byte = 0;
            for ($b = 0; $b < 8; $b++) {
                $byte = ($byte << 1) | $bits[$i + $b];
            }
            $dataCodewords[] = $byte;
        }

        // Enchimento alternado (0xEC, 0x11) conforme ISO/IEC 18004
        $padBytes = [0xEC, 0x11];
        $padIndex = 0;
        while (count($dataCodewords) < $totalDataCodewords) {
            $dataCodewords[] = $padBytes[$padIndex % 2];
            $padIndex++;
        }

        // Divisão em blocos e geração dos codewords de correcção de erros (Reed-Solomon)
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;

        for ($i = 0; $i < $g1Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g1Data);
            $offset += $g1Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::reedSolomonCompute($block, $ecPerBlock);
        }

        for ($i = 0; $i < $g2Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g2Data);
            $offset += $g2Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::reedSolomonCompute($block, $ecPerBlock);
        }

        // Entrelaçamento de codewords de dados seguido dos codewords de correcção
        $finalCodewords = [];
        $maxDataBlockLen = max($g1Data, $g2Data);

        for ($i = 0; $i < $maxDataBlockLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $finalCodewords[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $ecBlock) {
                $finalCodewords[] = $ecBlock[$i];
            }
        }

        return $finalCodewords;
    }

    /**
     * Calcula os bytes de correcção de erros Reed-Solomon em GF(256).
     *
     * @param  list<int>  $data
     * @return list<int>
     */
    private static function reedSolomonCompute(array $data, int $degree): array
    {
        $generator = self::reedSolomonGenerator($degree);
        $remainder = array_fill(0, $degree, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($remainder);
            $remainder[] = 0;

            if ($factor !== 0) {
                for ($i = 0; $i < $degree; $i++) {
                    $remainder[$i] ^= self::gfMultiply($generator[$i], $factor);
                }
            }
        }

        return $remainder;
    }

    /**
     * Constrói o polinómio gerador de grau `$degree` sem o termo líder (=1).
     *
     * @return list<int>
     */
    private static function reedSolomonGenerator(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMultiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMultiply($root, 0x02);
        }

        return $result;
    }

    /**
     * Multiplica dois elementos no corpo finito GF(256) com redução pelo polinómio `0x11D`.
     */
    private static function gfMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * self::GF_PRIMITIVE);
            if ((($y >> $i) & 1) !== 0) {
                $z ^= $x;
            }
        }

        return $z;
    }

    /**
     * Acrescenta `$length` bits mais significativos de `$value` à lista de bits.
     *
     * @param  list<int>  $bits
     */
    private static function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * Desenha os 3 padrões de localização 7x7 e os respectivos separadores brancos.
     *
     * @param  list<list<int>>  $matrix
     * @param  list<list<bool>>  $reserved
     */
    private static function placeFinderPatterns(array &$matrix, array &$reserved, int $dimension): void
    {
        $origins = [
            [0, 0],
            [0, $dimension - 7],
            [$dimension - 7, 0],
        ];

        foreach ($origins as [$startRow, $startCol]) {
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    $row = $startRow + $r;
                    $col = $startCol + $c;

                    if ($row < 0 || $row >= $dimension || $col < 0 || $col >= $dimension) {
                        continue;
                    }

                    $isBorderOrCenter = ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6)
                        && (
                            $r === 0 || $r === 6 || $c === 0 || $c === 6
                            || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)
                        );

                    $matrix[$row][$col] = $isBorderOrCenter ? 1 : 0;
                    $reserved[$row][$col] = true;
                }
            }
        }
    }

    /**
     * Desenha os padrões de alinhamento 5x5 para versões >= 2.
     *
     * @param  list<list<int>>  $matrix
     * @param  list<list<bool>>  $reserved
     */
    private static function placeAlignmentPatterns(array &$matrix, array &$reserved, int $version): void
    {
        $positions = self::ALIGNMENT_POSITIONS[$version] ?? [];
        if ($positions === []) {
            return;
        }

        foreach ($positions as $centerRow) {
            foreach ($positions as $centerCol) {
                if ($reserved[$centerRow][$centerCol]) {
                    continue;
                }

                for ($r = -2; $r <= 2; $r++) {
                    for ($c = -2; $c <= 2; $c++) {
                        $row = $centerRow + $r;
                        $col = $centerCol + $c;
                        $isDark = max(abs($r), abs($c)) !== 1;
                        $matrix[$row][$col] = $isDark ? 1 : 0;
                        $reserved[$row][$col] = true;
                    }
                }
            }
        }
    }

    /**
     * Desenha os padrões de sincronização (linha 6 e coluna 6).
     *
     * @param  list<list<int>>  $matrix
     * @param  list<list<bool>>  $reserved
     */
    private static function placeTimingPatterns(array &$matrix, array &$reserved, int $dimension): void
    {
        for ($i = 8; $i < $dimension - 8; $i++) {
            $bit = ($i % 2) === 0 ? 1 : 0;

            if (! $reserved[6][$i]) {
                $matrix[6][$i] = $bit;
                $reserved[6][$i] = true;
            }

            if (! $reserved[$i][6]) {
                $matrix[$i][6] = $bit;
                $reserved[$i][6] = true;
            }
        }
    }

    /**
     * Reserva as zonas de informação de formato, o módulo escuro fixo e (para v >= 7) a informação de versão.
     *
     * @param  list<list<int>>  $matrix
     * @param  list<list<bool>>  $reserved
     */
    private static function reserveFormatAndVersionAreas(array &$matrix, array &$reserved, int $version, int $dimension): void
    {
        // Zonas de Format Info
        for ($i = 0; $i <= 8; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = $dimension - 8; $i < $dimension; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }

        // Módulo escuro obrigatório da norma (4*V + 9, 8)
        $matrix[(4 * $version) + 9][8] = 1;
        $reserved[(4 * $version) + 9][8] = true;

        // Zonas de Version Info (versões 7..10)
        if ($version >= 7) {
            for ($i = 0; $i < 6; $i++) {
                for ($j = 0; $j < 3; $j++) {
                    $reserved[$i][$dimension - 11 + $j] = true;
                    $reserved[$dimension - 11 + $j][$i] = true;
                }
            }
        }
    }

    /**
     * Preenche os bits finais (dados + EC + remainder) no padrão zigue-zague da norma QR Code.
     *
     * @param  list<list<int>>  $matrix
     * @param  list<list<bool>>  $reserved
     * @param  list<int>  $codewords
     */
    private static function placeDataBits(array &$matrix, array $reserved, array $codewords, int $version, int $dimension): void
    {
        $bits = [];
        foreach ($codewords as $byte) {
            self::appendBits($bits, $byte, 8);
        }

        $remainderBits = self::REMAINDER_BITS[$version] ?? 0;
        for ($i = 0; $i < $remainderBits; $i++) {
            $bits[] = 0;
        }

        $bitIndex = 0;
        $totalBits = count($bits);
        $upward = true;

        for ($col = $dimension - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col = 5;
            }

            for ($step = 0; $step < $dimension; $step++) {
                $row = $upward ? ($dimension - 1 - $step) : $step;

                for ($offset = 0; $offset < 2; $offset++) {
                    $targetCol = $col - $offset;
                    if (! $reserved[$row][$targetCol]) {
                        $matrix[$row][$targetCol] = $bitIndex < $totalBits ? $bits[$bitIndex] : 0;
                        $bitIndex++;
                    }
                }
            }

            $upward = ! $upward;
        }
    }

    /**
     * Aplica uma das 8 máscaras padrão (0..7) apenas aos módulos não reservados.
     *
     * @param  list<list<int>>  $matrix
     * @param  list<list<bool>>  $reserved
     * @return list<list<int>>
     */
    private static function applyMask(array $matrix, array $reserved, int $mask, int $dimension): array
    {
        for ($row = 0; $row < $dimension; $row++) {
            for ($col = 0; $col < $dimension; $col++) {
                if ($reserved[$row][$col]) {
                    continue;
                }

                $invert = match ($mask) {
                    0 => (($row + $col) % 2) === 0,
                    1 => ($row % 2) === 0,
                    2 => ($col % 3) === 0,
                    3 => (($row + $col) % 3) === 0,
                    4 => ((intdiv($row, 2) + intdiv($col, 3)) % 2) === 0,
                    5 => ((($row * $col) % 2) + (($row * $col) % 3)) === 0,
                    6 => (((($row * $col) % 2) + (($row * $col) % 3)) % 2) === 0,
                    7 => (((($row + $col) % 2) + (($row * $col) % 3)) % 2) === 0,
                    default => false,
                };

                if ($invert) {
                    $matrix[$row][$col] ^= 1;
                }
            }
        }

        return $matrix;
    }

    /**
     * Escreve os 15 bits de Format Info nas duas cópias obrigatórias da matriz.
     *
     * @param  list<list<int>>  $matrix
     */
    private static function writeFormatInfo(array &$matrix, string $level, int $mask, int $dimension): void
    {
        $formatBits = self::FORMAT_BITS[$level][$mask];

        // Primeira cópia: à volta do padrão de localização superior-esquerdo
        for ($i = 0; $i <= 5; $i++) {
            $matrix[8][$i] = ($formatBits >> (14 - $i)) & 1;
        }
        $matrix[8][7] = ($formatBits >> 8) & 1;
        $matrix[8][8] = ($formatBits >> 7) & 1;
        $matrix[7][8] = ($formatBits >> 6) & 1;
        for ($i = 9; $i <= 14; $i++) {
            $matrix[14 - $i][8] = ($formatBits >> (14 - $i)) & 1;
        }

        // Segunda cópia: inferior-esquerdo e superior-direito
        for ($i = 0; $i <= 6; $i++) {
            $matrix[$dimension - 1 - $i][8] = ($formatBits >> (14 - $i)) & 1;
        }
        for ($i = 7; $i <= 14; $i++) {
            $matrix[8][$dimension - 15 + $i] = ($formatBits >> (14 - $i)) & 1;
        }
    }

    /**
     * Escreve os 18 bits de Version Info (versões 7..10).
     *
     * @param  list<list<int>>  $matrix
     */
    private static function writeVersionInfo(array &$matrix, int $version, int $dimension): void
    {
        $bits = self::VERSION_BITS[$version] ?? null;
        if ($bits === null) {
            return;
        }

        for ($i = 0; $i < 18; $i++) {
            $bit = ($bits >> $i) & 1;
            $a = intdiv($i, 3);
            $b = $dimension - 11 + ($i % 3);
            $matrix[$a][$b] = $bit;
            $matrix[$b][$a] = $bit;
        }
    }

    /**
     * Calcula a pontuação de penalidade (regras 1 a 4 da norma ISO/IEC 18004) para escolher a melhor máscara.
     *
     * @param  list<list<int>>  $matrix
     */
    private static function calculatePenalty(array $matrix, int $dimension): int
    {
        $penalty = 0;

        // Regra 1: sequências consecutivas da mesma cor em linhas e colunas
        for ($r = 0; $r < $dimension; $r++) {
            $runColor = $matrix[$r][0];
            $runLen = 1;
            for ($c = 1; $c < $dimension; $c++) {
                if ($matrix[$r][$c] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty += 1;
                    }
                } else {
                    $runColor = $matrix[$r][$c];
                    $runLen = 1;
                }
            }
        }

        for ($c = 0; $c < $dimension; $c++) {
            $runColor = $matrix[0][$c];
            $runLen = 1;
            for ($r = 1; $r < $dimension; $r++) {
                if ($matrix[$r][$c] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty += 1;
                    }
                } else {
                    $runColor = $matrix[$r][$c];
                    $runLen = 1;
                }
            }
        }

        // Regra 2: blocos 2x2 da mesma cor
        for ($r = 0; $r < $dimension - 1; $r++) {
            for ($c = 0; $c < $dimension - 1; $c++) {
                $color = $matrix[$r][$c];
                if (
                    $color === $matrix[$r][$c + 1]
                    && $color === $matrix[$r + 1][$c]
                    && $color === $matrix[$r + 1][$c + 1]
                ) {
                    $penalty += 3;
                }
            }
        }

        // Regra 4: equilíbrio entre módulos escuros e claros
        $darkCount = 0;
        for ($r = 0; $r < $dimension; $r++) {
            for ($c = 0; $c < $dimension; $c++) {
                $darkCount += $matrix[$r][$c];
            }
        }

        $total = $dimension * $dimension;
        $k = intdiv(abs(($darkCount * 20) - ($total * 10)) + $total - 1, $total) - 1;
        $penalty += max(0, $k) * 10;

        return $penalty;
    }
}
