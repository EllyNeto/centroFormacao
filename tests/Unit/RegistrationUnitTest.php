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
            'enrollment_id',
            'room_id',
            'academic_year',
            'registration_date',
            'status',
            'notes',
        ], $registration->getFillable());
    }

    public function test_registration_uses_soft_deletes_and_casts(): void
    {
        $registration = new Registration;
        $casts = $registration->getCasts();

        $this->assertContains(SoftDeletes::class, class_uses_recursive(Registration::class));
        $this->assertSame('date', $casts['registration_date']);
        $this->assertSame('datetime', $casts['deleted_at']);
    }

    public function test_registration_formatted_code_and_status_badges(): void
    {
        $registration = new Registration(['status' => 'Activa']);
        $registration->id = 12;

        $this->assertSame('MAT-0012', $registration->formattedCode());
        $this->assertSame('badge-success', $registration->statusBadgeClass());

        $canceled = new Registration(['status' => 'Cancelada']);
        $this->assertSame('badge-danger', $canceled->statusBadgeClass());
    }
}
