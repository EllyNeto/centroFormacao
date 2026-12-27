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
            'area',
            'description',
            'duration',
            'duration_unit',
            'status',
            'value',
            'image',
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

    public function test_course_cover_image_prioritizes_uploaded_image_over_theme_fallback(): void
    {
        $course = new Course([
            'name' => 'Desenvolvimento Web Full-Stack (Laravel)',
            'image' => 'courses/capa-personalizada.jpg',
        ]);

        $this->assertSame('storage/courses/capa-personalizada.jpg', $course->coverImagePath());
    }

    public function test_course_area_uses_explicit_value_or_resolves_automatically(): void
    {
        $explicit = new Course([
            'name' => 'Curso Genérico',
            'area' => Course::AREA_ADMINISTRATION,
        ]);
        $this->assertSame(Course::AREA_ADMINISTRATION, $explicit->resolvedArea());
        $this->assertSame('Administração', $explicit->areaLabel());

        $cases = [
            'Desenvolvimento Web Full-Stack (Laravel)' => [Course::AREA_TECHNOLOGY, 'Tecnologia'],
            'Administração de Redes Cisco (CCNA)' => [Course::AREA_TECHNOLOGY, 'Tecnologia'],
            'Gestão de Bases de Dados SQL' => [Course::AREA_TECHNOLOGY, 'Tecnologia'],
            'Contabilidade Geral e Finanças' => [Course::AREA_ADMINISTRATION, 'Administração'],
            'Marketing Digital e Redes Sociais' => [Course::AREA_ADMINISTRATION, 'Administração'],
            'Inglês Conversacional' => [Course::AREA_OTHER, 'Diversos'],
        ];

        foreach ($cases as $courseName => [$expectedArea, $expectedLabel]) {
            $course = new Course(['name' => $courseName]);

            $this->assertSame($expectedArea, $course->resolvedArea(), "Falha ao resolver área para: {$courseName}");
            $this->assertSame($expectedLabel, $course->areaLabel(), "Falha ao resolver rótulo de área para: {$courseName}");
        }
    }

    public function test_course_formats_duration_according_to_selected_unit(): void
    {
        $this->assertSame([
            Course::DURATION_UNIT_WEEKS => 'Semanas',
            Course::DURATION_UNIT_MONTHS => 'Meses',
        ], Course::DURATION_UNITS);

        $weeksSingular = new Course(['duration' => 1, 'duration_unit' => Course::DURATION_UNIT_WEEKS]);
        $weeksPlural = new Course(['duration' => 4, 'duration_unit' => Course::DURATION_UNIT_WEEKS]);
        $monthsSingular = new Course(['duration' => 1, 'duration_unit' => Course::DURATION_UNIT_MONTHS]);
        $monthsPlural = new Course(['duration' => 3, 'duration_unit' => Course::DURATION_UNIT_MONTHS]);
        $fallback = new Course(['duration' => 2, 'duration_unit' => 'hours']);

        $this->assertSame('1 semana', $weeksSingular->formattedDuration());
        $this->assertSame('1 Semana', $weeksSingular->formattedDuration(true));
        $this->assertSame('4 semanas', $weeksPlural->formattedDuration());
        $this->assertSame('4 Semanas', $weeksPlural->formattedDuration(true));
        $this->assertSame('4 semanas', $weeksPlural->shortDuration());

        $this->assertSame('1 mês', $monthsSingular->formattedDuration());
        $this->assertSame('1 Mês', $monthsSingular->formattedDuration(true));
        $this->assertSame('3 meses', $monthsPlural->formattedDuration());
        $this->assertSame('3 Meses', $monthsPlural->formattedDuration(true));
        $this->assertSame('3 meses', $monthsPlural->shortDuration());

        $this->assertSame(Course::DURATION_UNIT_WEEKS, $fallback->resolvedDurationUnit());
        $this->assertSame('2 semanas', $fallback->formattedDuration());
        $this->assertLessThan($monthsPlural->durationInHoursForSorting(), $weeksPlural->durationInHoursForSorting());
    }
}
