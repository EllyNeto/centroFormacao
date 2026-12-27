<?php

namespace Tests\Unit;

use App\Models\Teacher;
use App\Support\IdentityDocument;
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
            'document_type',
            'number_of_identify',
            'email',
            'gender',
            'specialization',
            'specialization_2',
            'specialization_3',
            'phone',
            'image',
        ], $teacher->getFillable());
    }

    public function test_specializations_returns_only_non_empty_values(): void
    {
        $teacher = new Teacher([
            'specialization' => 'Engenharia de Software',
            'specialization_2' => '   ',
            'specialization_3' => 'Cibersegurança',
        ]);

        $this->assertSame(['Engenharia de Software', 'Cibersegurança'], $teacher->specializations());

        $teacherWithAll = new Teacher([
            'specialization' => 'Engenharia de Software',
            'specialization_2' => 'Redes de Computadores',
            'specialization_3' => 'Cibersegurança',
        ]);

        $this->assertSame(
            ['Engenharia de Software', 'Redes de Computadores', 'Cibersegurança'],
            $teacherWithAll->specializations(),
        );
    }

    public function test_teacher_uses_soft_deletes_and_casts_deleted_at(): void
    {
        $teacher = new Teacher;
        $casts = $teacher->getCasts();

        $this->assertContains(SoftDeletes::class, class_uses_recursive(Teacher::class));
        $this->assertArrayHasKey('deleted_at', $casts);
        $this->assertSame('datetime', $casts['deleted_at']);
    }

    public function test_teacher_document_helpers_resolve_and_format_document(): void
    {
        $defaultDoc = new Teacher(['number_of_identify' => '000123456LA042']);
        $this->assertSame(IdentityDocument::TYPE_BI, $defaultDoc->resolvedDocumentType());
        $this->assertSame('BI: 000123456LA042', $defaultDoc->formattedDocument());

        $licenseDoc = new Teacher([
            'document_type' => IdentityDocument::TYPE_DRIVER_LICENSE,
            'number_of_identify' => 'CC12345678',
        ]);
        $this->assertSame('Carta de Condução', $licenseDoc->documentTypeLabel());
        $this->assertSame('Carta de Condução: CC12345678', $licenseDoc->formattedDocument());
    }
}
