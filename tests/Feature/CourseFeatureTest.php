<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::TINY_PNG_BASE64));
    }

    private function createCourse(array $overrides = []): Course
    {
        return Course::create(array_merge([
            'name' => 'Curso de Teste',
            'description' => 'Descrição do curso de teste',
            'duration' => 30,
            'status' => true,
            'value' => 15000.00,
        ], $overrides));
    }

    public function test_can_list_courses(): void
    {
        $this->createCourse(['name' => 'Curso 1']);
        $this->createCourse(['name' => 'Curso 2']);

        $response = $this->get(route('course.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.course.list.index');
        $response->assertViewHas('courses');
    }

    public function test_can_display_create_course_page(): void
    {
        $response = $this->get(route('course.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.course.create.index');
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('name="image"', false);
        $response->assertSee('name="duration_unit"', false);
    }

    public function test_can_store_a_new_course(): void
    {
        Storage::fake('public');

        $data = [
            'name' => 'Curso de Laravel',
            'area' => Course::AREA_TECHNOLOGY,
            'description' => 'Descrição detalhada do curso',
            'duration' => 8,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => 1,
            'value' => 25000.00,
            'image' => $this->fakePng('laravel.png'),
        ];

        $response = $this->post(route('course.store'), $data);

        $response->assertRedirect(route('course.index'));
        $this->assertDatabaseHas('courses', [
            'name' => 'Curso de Laravel',
            'area' => Course::AREA_TECHNOLOGY,
            'duration' => 8,
        ]);

        $course = Course::where('name', 'Curso de Laravel')->firstOrFail();
        $this->assertNotNull($course->image);
        $this->assertStringStartsWith('courses/', $course->image);
        Storage::disk('public')->assertExists($course->image);

        $this->get(route('course.show', $course->id))
            ->assertStatus(200)
            ->assertSee($course->coverImageUrl(), false);

        $this->get(route('site.courses.index'))
            ->assertStatus(200)
            ->assertSee($course->coverImageUrl(), false);
    }

    public function test_can_store_a_course_without_description(): void
    {
        Storage::fake('public');

        $data = [
            'name' => 'Curso Sem Descrição',
            'description' => null,
            'duration' => 20,
            'status' => 1,
            'value' => 10000.00,
            'image' => $this->fakePng('sem-descricao.png'),
        ];

        $response = $this->post(route('course.store'), $data);

        $response->assertRedirect(route('course.index'));
        $this->assertDatabaseHas('courses', [
            'name' => 'Curso Sem Descrição',
            'description' => null,
        ]);

        $course = Course::where('name', 'Curso Sem Descrição')->firstOrFail();
        $this->assertNotNull($course->image);
        Storage::disk('public')->assertExists($course->image);
    }

    public function test_cannot_store_course_without_image(): void
    {
        $response = $this->post(route('course.store'), [
            'name' => 'Curso Sem Imagem',
            'duration' => 30,
            'status' => 1,
            'value' => 15000.00,
        ]);

        $response->assertSessionHasErrors([
            'image' => 'Adicione a imagem ilustrativa do curso.',
        ]);
        $this->assertDatabaseMissing('courses', [
            'name' => 'Curso Sem Imagem',
        ]);
    }

    public function test_cannot_store_course_with_invalid_image_file(): void
    {
        Storage::fake('public');

        $response = $this->post(route('course.store'), [
            'name' => 'Curso Com Ficheiro Inválido',
            'duration' => 30,
            'status' => 1,
            'value' => 15000.00,
            'image' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('courses', [
            'name' => 'Curso Com Ficheiro Inválido',
        ]);
    }

    public function test_can_show_course_details(): void
    {
        $course = $this->createCourse();

        $response = $this->get(route('course.show', $course->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.course.details.index');
        $response->assertViewHas('course');
    }

    public function test_can_display_edit_course_page(): void
    {
        $course = $this->createCourse();

        $response = $this->get(route('course.edit', $course->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.course.edit.index');
        $response->assertViewHas('course');
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('name="image"', false);
        $response->assertSee('name="duration_unit"', false);
    }

    public function test_can_update_a_course(): void
    {
        Storage::fake('public');
        $existingImagePath = $this->fakePng('original.png')->store('courses', 'public');
        $course = $this->createCourse(['image' => $existingImagePath]);

        $data = [
            'name' => 'Curso Actualizado',
            'description' => 'Nova descrição',
            'duration' => 6,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => 1,
            'value' => 30000.00,
        ];

        $response = $this->put(route('course.update', $course->id), $data);

        $response->assertRedirect(route('course.index'));
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Curso Actualizado',
            'image' => $existingImagePath,
        ]);
        Storage::disk('public')->assertExists($existingImagePath);
    }

    public function test_can_update_a_course_and_replace_its_image(): void
    {
        Storage::fake('public');
        $oldImagePath = $this->fakePng('antiga.png')->store('courses', 'public');
        $course = $this->createCourse(['image' => $oldImagePath]);

        $response = $this->put(route('course.update', $course->id), [
            'name' => 'Curso Com Nova Imagem',
            'description' => 'Descrição actualizada',
            'duration' => 6,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => 1,
            'value' => 35000.00,
            'image' => $this->fakePng('nova.png'),
        ]);

        $response->assertRedirect(route('course.index'));

        $course->refresh();
        $this->assertNotSame($oldImagePath, $course->image);
        $this->assertStringStartsWith('courses/', (string) $course->image);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists((string) $course->image);
    }

    public function test_can_delete_a_course(): void
    {
        $course = $this->createCourse();

        $response = $this->delete(route('course.destroy', $course->id));

        $response->assertRedirect(route('course.index'));
        $this->assertSoftDeleted('courses', [
            'id' => $course->id,
        ]);
    }

    public function test_cannot_delete_course_with_associated_enrollments(): void
    {
        $course = $this->createCourse(['name' => 'Curso Protegido']);

        Enrollment::create([
            'name' => 'Aluno Vinculado',
            'email' => 'vinculado@example.com',
            'phone' => '923111222',
            'number_of_identify' => '001122334LA045',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $course->id,
        ]);

        $this->delete(route('course.destroy', $course->id))
            ->assertRedirect(route('course.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('courses', ['id' => $course->id]);
    }

    public function test_cannot_create_duplicate_course_name(): void
    {
        Storage::fake('public');
        $this->createCourse(['name' => 'Curso Único']);

        $this->post(route('course.store'), [
            'name' => 'Curso Único',
            'duration' => 30,
            'status' => 1,
            'value' => 15000.00,
            'image' => $this->fakePng('duplicado.png'),
        ])->assertSessionHasErrors('name');
    }

    public function test_cannot_store_course_with_invalid_area(): void
    {
        Storage::fake('public');

        $this->post(route('course.store'), [
            'name' => 'Curso Área Inválida',
            'area' => 'area-inexistente',
            'description' => 'Descrição de teste',
            'duration' => 30,
            'status' => 1,
            'value' => 15000.00,
            'image' => $this->fakePng('area-invalida.png'),
        ])->assertSessionHasErrors('area');
    }

    public function test_can_store_and_update_course_with_duration_in_months_and_weeks(): void
    {
        Storage::fake('public');

        $this->post(route('course.store'), [
            'name' => 'Curso Intensivo de Gestão',
            'area' => Course::AREA_ADMINISTRATION,
            'description' => 'Formação prática em gestão empresarial.',
            'duration' => 3,
            'duration_unit' => Course::DURATION_UNIT_MONTHS,
            'status' => 1,
            'value' => 60000.00,
            'image' => $this->fakePng('gestao.png'),
        ])->assertRedirect(route('course.index'));

        $course = Course::where('name', 'Curso Intensivo de Gestão')->firstOrFail();
        $this->assertSame(3, (int) $course->duration);
        $this->assertSame(Course::DURATION_UNIT_MONTHS, $course->duration_unit);

        $this->get(route('course.show', $course->id))
            ->assertStatus(200)
            ->assertSee('3 meses');

        $this->get(route('site.courses.index'))
            ->assertStatus(200)
            ->assertSee('3 Meses');

        $this->put(route('course.update', $course->id), [
            'name' => 'Curso Intensivo de Gestão',
            'area' => Course::AREA_ADMINISTRATION,
            'description' => 'Formação prática em gestão empresarial.',
            'duration' => 4,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => 1,
            'value' => 60000.00,
        ])->assertRedirect(route('course.index'));

        $course->refresh();
        $this->assertSame(4, (int) $course->duration);
        $this->assertSame(Course::DURATION_UNIT_WEEKS, $course->duration_unit);
    }

    public function test_cannot_store_course_with_invalid_duration_unit(): void
    {
        Storage::fake('public');

        $this->post(route('course.store'), [
            'name' => 'Curso Unidade Inválida',
            'description' => 'Descrição válida',
            'duration' => 4,
            'duration_unit' => 'hours',
            'status' => 1,
            'value' => 15000.00,
            'image' => $this->fakePng('unidade.png'),
        ])->assertSessionHasErrors('duration_unit');
    }

    public function test_requires_months_when_duration_exceeds_twelve_weeks(): void
    {
        Storage::fake('public');

        // 13 semanas deve ser rejeitado exigindo a unidade "Meses"
        $this->post(route('course.store'), [
            'name' => 'Curso Acima de 12 Semanas',
            'description' => 'Descrição válida',
            'duration' => 13,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => 1,
            'value' => 30000.00,
            'image' => $this->fakePng('semanas-excesso.png'),
        ])->assertSessionHasErrors([
            'duration' => 'Para durações superiores a 12 semanas, seleccione a unidade "Meses".',
        ]);

        // 12 semanas exactamente deve ser aceite
        $this->post(route('course.store'), [
            'name' => 'Curso 12 Semanas',
            'description' => 'Descrição válida',
            'duration' => 12,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => 1,
            'value' => 30000.00,
            'image' => $this->fakePng('semanas-limite.png'),
        ])->assertRedirect(route('course.index'));

        $course = Course::where('name', 'Curso 12 Semanas')->firstOrFail();

        // Na edição, 13 semanas também é rejeitado
        $this->put(route('course.update', $course->id), [
            'name' => $course->name,
            'description' => $course->description,
            'duration' => 13,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => 1,
            'value' => 30000.00,
        ])->assertSessionHasErrors([
            'duration' => 'Para durações superiores a 12 semanas, seleccione a unidade "Meses".',
        ]);

        // Na edição, 13 meses é aceite
        $this->put(route('course.update', $course->id), [
            'name' => $course->name,
            'description' => $course->description,
            'duration' => 13,
            'duration_unit' => Course::DURATION_UNIT_MONTHS,
            'status' => 1,
            'value' => 30000.00,
        ])->assertRedirect(route('course.index'));

        $course->refresh();
        $this->assertSame(13, (int) $course->duration);
        $this->assertSame(Course::DURATION_UNIT_MONTHS, $course->duration_unit);
    }
}
