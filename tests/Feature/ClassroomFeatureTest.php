<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassroomFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function createClassroom(array $overrides = []): Classroom
    {
        return Classroom::create(array_merge([
            'number_of_classroom' => 101,
            'capacity' => 30,
            'description' => 'Sala climatizada com projetor.',
        ], $overrides));
    }

    public function test_can_list_classrooms(): void
    {
        $this->createClassroom(['number_of_classroom' => 101]);
        $this->createClassroom(['number_of_classroom' => 102]);

        $response = $this->get(route('classroom.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.classroom.list.index');
        $response->assertViewHas('classrooms');
    }

    public function test_can_display_create_classroom_page(): void
    {
        $response = $this->get(route('classroom.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.classroom.create.index');
    }

    public function test_can_store_a_new_classroom(): void
    {
        $data = [
            'number_of_classroom' => 201,
            'capacity' => 25,
            'description' => 'Laboratório multimédia',
        ];

        $response = $this->post(route('classroom.store'), $data);

        $response->assertRedirect(route('classroom.index'));
        $this->assertDatabaseHas('classrooms', [
            'number_of_classroom' => 201,
            'capacity' => 25,
        ]);
    }

    public function test_store_validates_required_and_unique_fields(): void
    {
        $this->createClassroom(['number_of_classroom' => 301]);

        $response = $this->post(route('classroom.store'), [
            'number_of_classroom' => 301,
            'capacity' => '',
        ]);

        $response->assertSessionHasErrors(['number_of_classroom', 'capacity']);
    }

    public function test_can_show_classroom_details(): void
    {
        $classroom = $this->createClassroom();

        $response = $this->get(route('classroom.show', $classroom->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.classroom.details.index');
        $response->assertViewHas('classroom');
    }

    public function test_can_display_edit_classroom_page(): void
    {
        $classroom = $this->createClassroom();

        $response = $this->get(route('classroom.edit', $classroom->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.classroom.edit.index');
        $response->assertViewHas('classroom');
    }

    public function test_can_update_a_classroom(): void
    {
        $classroom = $this->createClassroom(['number_of_classroom' => 401]);

        $data = [
            'number_of_classroom' => 401,
            'capacity' => 35,
            'description' => 'Capacidade aumentada para 35 alunos',
        ];

        $response = $this->put(route('classroom.update', $classroom->id), $data);

        $response->assertRedirect(route('classroom.index'));
        $this->assertDatabaseHas('classrooms', [
            'id' => $classroom->id,
            'capacity' => 35,
            'description' => 'Capacidade aumentada para 35 alunos',
        ]);
    }

    public function test_can_delete_a_classroom(): void
    {
        $classroom = $this->createClassroom();

        $response = $this->delete(route('classroom.destroy', $classroom->id));

        $response->assertRedirect(route('classroom.index'));
        $this->assertSoftDeleted('classrooms', [
            'id' => $classroom->id,
        ]);
    }
}
