<?php

namespace Tests\Unit;

use App\Models\Course;
use PHPUnit\Framework\TestCase;

class CourseUnitTest extends TestCase
{
    public function test_course_table_name_is_courses(): void
    {
        $course = new Course;

        $this->assertSame('courses', $course->getTable());
    }

    public function test_course_fillable_attributes(): void
    {
        $course = new Course;

        $this->assertEquals([
            'name',
            'description',
            'duration',
            'status',
            'value',
        ], $course->getFillable());
    }

    public function test_course_casts(): void
    {
        $course = new Course;
        $casts = $course->getCasts();

        $this->assertArrayHasKey('status', $casts);
        $this->assertSame('boolean', $casts['status']);
        $this->assertArrayHasKey('value', $casts);
        $this->assertSame('decimal:2', $casts['value']);
        $this->assertArrayHasKey('deleted_at', $casts);
        $this->assertSame('datetime', $casts['deleted_at']);
    }
}
