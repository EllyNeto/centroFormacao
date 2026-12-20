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

    public function test_course_cover_image_is_resolved_from_course_name(): void
    {
        $cases = [
            'Desenvolvimento Web Full-Stack (Laravel)' => 'site/img/courses/web-development.jpg',
            'Administração de Redes Cisco (CCNA)' => 'site/img/courses/networking.jpg',
            'Excel Avançado e Power BI' => 'site/img/courses/data-analytics.jpg',
            'Design Gráfico e UX/UI' => 'site/img/courses/design-ux.jpg',
            'Cibersegurança e Protecção de Dados' => 'site/img/courses/cybersecurity.jpg',
            'Informática na Óptica do Utilizador' => 'site/img/courses/office-informatics.jpg',
            'Manutenção de Computadores e Hardware' => 'site/img/courses/hardware-maintenance.jpg',
            'Contabilidade Geral e Gestão' => 'site/img/courses/business-management.jpg',
            'Curso Personalizado Especial' => 'site/img/courses/general-training.jpg',
        ];

        foreach ($cases as $courseName => $expectedPath) {
            $course = new Course(['name' => $courseName]);

            $this->assertSame($expectedPath, $course->coverImagePath(), "Falha ao resolver imagem para: {$courseName}");
        }
    }
}
