<?php

namespace Tests\Unit;

use App\Models\Classroom;
use PHPUnit\Framework\TestCase;

class ClassroomUnitTest extends TestCase
{
    public function test_classroom_table_name_is_classrooms(): void
    {
        $classroom = new Classroom;

        $this->assertSame('classrooms', $classroom->getTable());
    }

    public function test_classroom_fillable_attributes(): void
    {
        $classroom = new Classroom;

        $this->assertEquals([
            'number_of_classroom',
            'capacity',
            'description',
        ], $classroom->getFillable());
    }

    public function test_classroom_casts(): void
    {
        $classroom = new Classroom;
        $casts = $classroom->getCasts();

        $this->assertArrayHasKey('number_of_classroom', $casts);
        $this->assertSame('integer', $casts['number_of_classroom']);
        $this->assertArrayHasKey('capacity', $casts);
        $this->assertSame('integer', $casts['capacity']);
        $this->assertArrayHasKey('deleted_at', $casts);
        $this->assertSame('datetime', $casts['deleted_at']);
    }
}
