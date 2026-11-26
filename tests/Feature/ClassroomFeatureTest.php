<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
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

    public function test_cannot_reduce_classroom_capacity_below_occupied_seats_or_delete_active_classroom(): void
    {
        $classroom = $this->createClassroom(['number_of_classroom' => 501, 'capacity' => 10]);
        $course = Course::create([
            'name' => 'Curso Capacidade',
            'description' => 'Teste',
            'duration' => 30,
            'status' => true,
            'value' => 20000.00,
        ]);
        $teacher = Teacher::create([
            'name' => 'Formador Capacidade',
            'number_of_identify' => '005566778LA042',
            'email' => 'cap@example.com',
            'gender' => 'Masculino',
            'specialization' => 'TI',
            'phone' => '923400500',
        ]);
        $room = Room::create([
            'name' => 'Turma Capacidade',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 10,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'days_of_week' => ['Segunda-feira'],
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $enrollment = Enrollment::create([
                'name' => 'Aluno '.$i,
                'email' => "aluno{$i}@example.com",
                'phone' => '92400000'.$i,
                'number_of_identify' => "00100000{$i}LA045",
                'shift' => 'Manhã',
                'status' => 'Pendente',
                'date' => now(),
                'course_id' => $course->id,
            ]);
            Registration::create([
                'enrollment_id' => $enrollment->id,
                'room_id' => $room->id,
                'academic_year' => '2026',
                'registration_date' => '2026-11-23',
                'status' => Registration::STATUS_PENDING,
            ]);
        }

        // Reduzir para 2 lugares com 3 matriculados deve falhar sem alterar nem propagar max_capacity
        $this->put(route('classroom.update', $classroom->id), [
            'number_of_classroom' => 501,
            'capacity' => 2,
            'description' => 'Reduzida',
        ])->assertSessionHasErrors('capacity');

        $this->assertSame(10, $classroom->fresh()->capacity);
        $this->assertSame(10, $room->fresh()->max_capacity);

        // Reduzir para 3 lugares (igual à lotação actual) deve passar e propagar
        $this->put(route('classroom.update', $classroom->id), [
            'number_of_classroom' => 501,
            'capacity' => 3,
            'description' => 'Ajustada',
        ])->assertRedirect(route('classroom.index'));

        $this->assertSame(3, $classroom->fresh()->capacity);
        $this->assertSame(3, $room->fresh()->max_capacity);

        // Eliminar sala com turma aberta deve ser bloqueado com erro amigável
        $this->delete(route('classroom.destroy', $classroom->id))
            ->assertRedirect(route('classroom.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('classrooms', ['id' => $classroom->id]);
    }

    public function test_creating_classroom_with_soft_deleted_number_returns_validation_error_without_sql_exception(): void
    {
        $classroom = $this->createClassroom(['number_of_classroom' => 601]);
        $classroom->delete();

        $this->post(route('classroom.store'), [
            'number_of_classroom' => 601,
            'capacity' => 20,
        ])->assertSessionHasErrors('number_of_classroom');
    }
}
