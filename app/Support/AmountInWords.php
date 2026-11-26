<?php

namespace App\Support;

/**
 * Converte valores monetários em Kwanzas (AOA / Kz) e cêntimos para português (pt-AO).
 */
final class AmountInWords
{
    /** @var array<int, string> */
    private const UNITS = [
        0 => '',
        1 => 'um',
        2 => 'dois',
        3 => 'três',
        4 => 'quatro',
        5 => 'cinco',
        6 => 'seis',
        7 => 'sete',
        8 => 'oito',
        9 => 'nove',
    ];

    /** @var array<int, string> */
    private const TEENS = [
        10 => 'dez',
        11 => 'onze',
        12 => 'doze',
        13 => 'treze',
        14 => 'catorze',
        15 => 'quinze',
        16 => 'dezasseis',
        17 => 'dezassete',
        18 => 'dezoito',
        19 => 'dezanove',
    ];

    /** @var array<int, string> */
    private const TENS = [
        2 => 'vinte',
        3 => 'trinta',
        4 => 'quarenta',
        5 => 'cinquenta',
        6 => 'sessenta',
        7 => 'setenta',
        8 => 'oitenta',
        9 => 'noventa',
    ];

    /** @var array<int, string> */
    private const HUNDREDS = [
        1 => 'cento',
        2 => 'duzentos',
        3 => 'trezentos',
        4 => 'quatrocentos',
        5 => 'quinhentos',
        6 => 'seiscentos',
        7 => 'setecentos',
        8 => 'oitocentos',
        9 => 'novecentos',
    ];

    /**
     * Converte um montante em Kwanzas para texto por extenso (com cêntimos quando existirem).
     */
    public static function toKwanza(float|int|string $amount): string
    {
        $totalCents = max(0, (int) round(((float) $amount) * 100));
        $kwanzas = intdiv($totalCents, 100);
        $cents = $totalCents % 100;

        $parts = [];

        if ($kwanzas === 0 && $cents === 0) {
            return 'zero kwanzas';
        }

        if ($kwanzas > 0) {
            $kwanzaWords = self::integerToWords($kwanzas);
            $needsDe = $kwanzas >= 1000000 && ($kwanzas % 1000000) === 0;
            $unit = $kwanzas === 1 ? 'kwanza' : ($needsDe ? 'de kwanzas' : 'kwanzas');
            $parts[] = $kwanzaWords.' '.$unit;
        }

        if ($cents > 0) {
            $centWords = self::integerToWords($cents);
            $centUnit = $cents === 1 ? 'cêntimo' : 'cêntimos';
            $parts[] = $centWords.' '.$centUnit;
        }

        return implode(' e ', $parts);
    }

    /**
     * Converte um número inteiro não negativo (até 999 999 999 999) para português.
     */
    public static function integerToWords(int $number): string
    {
        if ($number === 0) {
            return 'zero';
        }

        $scales = [
            1000000000 => ['mil milhões', 'mil milhões'],
            1000000 => ['milhão', 'milhões'],
            1000 => ['mil', 'mil'],
            1 => ['', ''],
        ];

        $chunks = [];
        $remaining = $number;

        foreach ($scales as $divisor => [$singular, $plural]) {
            if ($remaining < $divisor) {
                continue;
            }

            $group = intdiv($remaining, $divisor);
            $remaining %= $divisor;

            if ($divisor === 1000 && $group === 1) {
                $chunks[] = ['value' => $group, 'divisor' => $divisor, 'text' => 'mil'];
            } else {
                $groupWords = self::hundredsToWords($group);
                $label = $group === 1 ? $singular : $plural;
                $text = $label !== '' ? $groupWords.' '.$label : $groupWords;
                $chunks[] = ['value' => $group, 'divisor' => $divisor, 'text' => $text];
            }
        }

        $result = '';
        $count = count($chunks);

        foreach ($chunks as $index => $chunk) {
            if ($index === 0) {
                $result = $chunk['text'];

                continue;
            }

            $isLast = ($index === $count - 1);
            $value = $chunk['value'];
            $useConjunction = $isLast && ($value < 100 || ($value % 100) === 0);

            $result .= ($useConjunction ? ' e ' : ', ').$chunk['text'];
        }

        return $result;
    }

    /**
     * Converte um inteiro entre 1 e 999 para extenso.
     */
    private static function hundredsToWords(int $number): string
    {
        if ($number === 100) {
            return 'cem';
        }

        $parts = [];
        $hundreds = intdiv($number, 100);
        $remainder = $number % 100;

        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds];
        }

        if ($remainder >= 10 && $remainder <= 19) {
            $parts[] = self::TEENS[$remainder];
        } else {
            $tens = intdiv($remainder, 10);
            $units = $remainder % 10;

            if ($tens > 0) {
                $parts[] = self::TENS[$tens];
            }
            if ($units > 0) {
                $parts[] = self::UNITS[$units];
            }
        }

        return implode(' e ', $parts);
    }
}
