<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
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
    }

    public function test_can_store_a_new_course(): void
    {
        $data = [
            'name' => 'Curso de Laravel',
            'description' => 'Descrição detalhada do curso',
            'duration' => 40,
            'status' => 1,
            'value' => 25000.00,
        ];

        $response = $this->post(route('course.store'), $data);

        $response->assertRedirect(route('course.index'));
        $this->assertDatabaseHas('courses', [
            'name' => 'Curso de Laravel',
            'duration' => 40,
        ]);
    }

    public function test_can_store_a_course_without_description(): void
    {
        $data = [
            'name' => 'Curso Sem Descrição',
            'description' => null,
            'duration' => 20,
            'status' => 1,
            'value' => 10000.00,
        ];

        $response = $this->post(route('course.store'), $data);

        $response->assertRedirect(route('course.index'));
        $this->assertDatabaseHas('courses', [
            'name' => 'Curso Sem Descrição',
            'description' => null,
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
    }

    public function test_can_update_a_course(): void
    {
        $course = $this->createCourse();

        $data = [
            'name' => 'Curso Actualizado',
            'description' => 'Nova descrição',
            'duration' => 60,
            'status' => 1,
            'value' => 30000.00,
        ];

        $response = $this->put(route('course.update', $course->id), $data);

        $response->assertRedirect(route('course.index'));
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Curso Actualizado',
        ]);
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
        $this->createCourse(['name' => 'Curso Único']);

        $this->post(route('course.store'), [
            'name' => 'Curso Único',
            'duration' => 30,
            'status' => 1,
            'value' => 15000.00,
        ])->assertSessionHasErrors('name');
    }
}
