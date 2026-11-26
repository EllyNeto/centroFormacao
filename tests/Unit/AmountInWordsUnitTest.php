<?php

namespace Tests\Unit;

use App\Support\AmountInWords;
use PHPUnit\Framework\TestCase;

class AmountInWordsUnitTest extends TestCase
{
    public function test_converts_key_kwanza_and_cent_amounts_with_pt_ao_agreement(): void
    {
        $this->assertSame('um kwanza', AmountInWords::toKwanza(1));
        $this->assertSame('vinte e um kwanzas', AmountInWords::toKwanza(21));
        $this->assertSame('cem kwanzas', AmountInWords::toKwanza(100));
        $this->assertSame('cento e um kwanzas', AmountInWords::toKwanza(101));
        $this->assertSame('mil kwanzas', AmountInWords::toKwanza(1000));
        $this->assertSame('um milhão de kwanzas', AmountInWords::toKwanza(1000000));
        $this->assertSame(
            'mil, duzentos e trinta e quatro kwanzas e cinquenta cêntimos',
            AmountInWords::toKwanza(1234.50)
        );
        $this->assertSame('um kwanza e um cêntimo', AmountInWords::toKwanza(1.01));
        $this->assertSame('zero kwanzas', AmountInWords::toKwanza(0));
    }
}
