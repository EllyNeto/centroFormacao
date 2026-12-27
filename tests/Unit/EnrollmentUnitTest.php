<?php

namespace Tests\Unit;

use App\Models\Enrollment;
use App\Support\IdentityDocument;
use Illuminate\Database\Eloquent\SoftDeletes;
use PHPUnit\Framework\TestCase;

class EnrollmentUnitTest extends TestCase
{
    public function test_enrollment_table_name_is_enrollments(): void
    {
        $enrollment = new Enrollment;

        $this->assertSame('enrollments', $enrollment->getTable());
    }

    public function test_enrollment_fillable_attributes(): void
    {
        $enrollment = new Enrollment;

        $this->assertEquals([
            'name',
            'email',
            'phone',
            'document_type',
            'number_of_identify',
            'gender',
            'image',
            'shift',
            'status',
            'date',
            'course_id',
            'course_fee',
            'discount_amount',
            'discount_reason',
            'fee_updated_by',
            'fee_updated_at',
        ], $enrollment->getFillable());
    }

    public function test_enrollment_uses_soft_deletes_and_casts(): void
    {
        $enrollment = new Enrollment;
        $casts = $enrollment->getCasts();

        $this->assertContains(SoftDeletes::class, class_uses_recursive(Enrollment::class));
        $this->assertSame('datetime', $casts['date']);
        $this->assertSame('datetime', $casts['deleted_at']);
    }

    public function test_enrollment_formatted_code_and_status_helpers(): void
    {
        $enrollment = new Enrollment(['status' => 'Pago']);
        $enrollment->id = 7;

        $this->assertSame('INS-0007', $enrollment->formattedCode());
        $this->assertSame('badge-success', $enrollment->statusBadgeClass());
        $this->assertTrue($enrollment->isPaid());
        $this->assertFalse($enrollment->isWaitlist());

        $waitlist = new Enrollment(['status' => 'Lista de Espera']);
        $this->assertSame('badge-secondary', $waitlist->statusBadgeClass());
        $this->assertTrue($waitlist->isWaitlist());

        $pending = new Enrollment(['status' => 'Pendente']);
        $this->assertSame('badge-warning', $pending->statusBadgeClass());
    }

    public function test_enrollment_document_helpers_resolve_and_format_document(): void
    {
        $defaultDoc = new Enrollment(['number_of_identify' => '007654321LA045']);
        $this->assertSame(IdentityDocument::TYPE_BI, $defaultDoc->resolvedDocumentType());
        $this->assertSame('Bilhete de Identidade (BI)', $defaultDoc->documentTypeLabel());
        $this->assertSame('BI', $defaultDoc->documentTypeLabel(true));
        $this->assertSame('BI: 007654321LA045', $defaultDoc->formattedDocument());

        $passportDoc = new Enrollment([
            'document_type' => IdentityDocument::TYPE_PASSPORT,
            'number_of_identify' => 'N1234567',
        ]);
        $this->assertSame(IdentityDocument::TYPE_PASSPORT, $passportDoc->resolvedDocumentType());
        $this->assertSame('Passaporte: N1234567', $passportDoc->formattedDocument());
    }
}
