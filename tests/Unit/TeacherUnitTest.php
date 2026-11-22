<?php

namespace Tests\Unit;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\SoftDeletes;
use PHPUnit\Framework\TestCase;

class TeacherUnitTest extends TestCase
{
    public function test_teacher_table_name_is_teachers(): void
    {
        $teacher = new Teacher;

        $this->assertSame('teachers', $teacher->getTable());
    }

    public function test_teacher_fillable_attributes(): void
    {
        $teacher = new Teacher;

        $this->assertEquals([
            'name',
            'number_of_identify',
            'email',
            'gender',
            'specialization',
            'phone',
            'image',
        ], $teacher->getFillable());
    }

    public function test_teacher_uses_soft_deletes_and_casts_deleted_at(): void
    {
        $teacher = new Teacher;
        $casts = $teacher->getCasts();

        $this->assertContains(SoftDeletes::class, class_uses_recursive(Teacher::class));
        $this->assertArrayHasKey('deleted_at', $casts);
        $this->assertSame('datetime', $casts['deleted_at']);
    }
}
