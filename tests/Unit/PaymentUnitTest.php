<?php

namespace Tests\Unit;

use App\Models\Payment;
use Illuminate\Database\Eloquent\SoftDeletes;
use PHPUnit\Framework\TestCase;

class PaymentUnitTest extends TestCase
{
    public function test_payment_table_and_soft_deletes_configuration(): void
    {
        $payment = new Payment;

        $this->assertSame('payments', $payment->getTable());
        $this->assertContains(SoftDeletes::class, class_uses_recursive(Payment::class));
    }

    public function test_payment_casts_and_status_helpers(): void
    {
        $confirmed = new Payment(['status' => Payment::STATUS_CONFIRMED]);
        $confirmed->id = 7;

        $this->assertSame('PAG-0007', $confirmed->formattedCode());
        $this->assertSame('Factura-Recibo', $confirmed->invoiceTitle());
        $this->assertSame('badge-success', $confirmed->statusBadgeClass());
        $this->assertTrue($confirmed->isConfirmed());

        $pending = new Payment(['status' => Payment::STATUS_PENDING]);
        $this->assertSame('Factura Pró-Forma', $pending->invoiceTitle());
        $this->assertSame('badge-warning', $pending->statusBadgeClass());
        $this->assertTrue($pending->isPending());

        $canceled = new Payment(['status' => Payment::STATUS_CANCELED]);
        $this->assertSame('Factura Anulada', $canceled->invoiceTitle());
        $this->assertSame('badge-danger', $canceled->statusBadgeClass());
        $this->assertTrue($canceled->isCanceled());
    }
}
