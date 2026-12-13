<?php

namespace Tests\Unit;

use App\Models\Registration;
use Illuminate\Database\Eloquent\SoftDeletes;
use PHPUnit\Framework\TestCase;

class RegistrationUnitTest extends TestCase
{
    public function test_registration_table_name_is_registrations(): void
    {
        $registration = new Registration;

        $this->assertSame('registrations', $registration->getTable());
    }

    public function test_registration_fillable_attributes(): void
    {
        $registration = new Registration;

        $this->assertEquals([
            'registration_code',
            'student_number',
            'enrollment_id',
            'room_id',
            'academic_year',
            'registration_date',
            'status',
            'confirmed_at',
            'notes',
        ], $registration->getFillable());
    }

    public function test_registration_uses_soft_deletes_and_casts(): void
    {
        $registration = new Registration;
        $casts = $registration->getCasts();

        $this->assertContains(SoftDeletes::class, class_uses_recursive(Registration::class));
        $this->assertSame('date', $casts['registration_date']);
        $this->assertSame('datetime', $casts['confirmed_at']);
        $this->assertSame('datetime', $casts['deleted_at']);
    }

    public function test_registration_formatted_code_is_coded_and_status_badges_match_two_states(): void
    {
        $withStoredCode = new Registration([
            'registration_code' => 'MAT-2026-482917',
            'status' => Registration::STATUS_ACTIVE,
        ]);
        $withStoredCode->id = 12;

        $this->assertSame('MAT-2026-482917', $withStoredCode->formattedCode());
        $this->assertSame('badge-success', $withStoredCode->statusBadgeClass());
        $this->assertTrue($withStoredCode->isConfirmed());

        $withoutStoredCode = new Registration([
            'academic_year' => '2026/2027',
            'status' => Registration::STATUS_DISABLED,
        ]);
        $withoutStoredCode->id = 12;

        $fallbackCode = $withoutStoredCode->formattedCode();
        $this->assertMatchesRegularExpression('/^MAT-2026-\d{6}$/', $fallbackCode);
        $this->assertStringNotContainsString('-000012', $fallbackCode);
        $this->assertSame('badge-danger', $withoutStoredCode->statusBadgeClass());
        $this->assertTrue($withoutStoredCode->isPending());

        $generatedCode = Registration::generateRegistrationCode('2026');
        $this->assertMatchesRegularExpression('/^MAT-2026-\d{6}$/', $generatedCode);
        $this->assertSame([Registration::STATUS_ACTIVE, Registration::STATUS_DISABLED], Registration::STATUSES);
    }
}
