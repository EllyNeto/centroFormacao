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

class RoomFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function createDependencies(): array
    {
        $course = Course::create([
            'name' => 'Curso de Redes',
            'description' => 'Fundamentos de redes',
            'duration' => 40,
            'status' => true,
            'value' => 25000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'Carlos Mendes',
            'number_of_identify' => '000123456LA042',
            'email' => 'carlos@example.com',
            'gender' => 'Masculino',
            'specialization' => 'Redes',
            'phone' => '923000001',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 101,
            'capacity' => 25,
            'description' => 'Laboratório de redes',
        ]);

        return [$course, $teacher, $classroom];
    }

    private function createRoom(array $overrides = []): Room
    {
        [$course, $teacher, $classroom] = $this->createDependencies();

        return Room::create(array_merge([
            'name' => 'Turma Redes - Manhã T1',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => $classroom->capacity,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'start_date' => '2026-12-01',
            'end_date' => '2027-02-01',
            'days_of_week' => ['Segunda-feira', 'Quarta-feira', 'Sexta-feira'],
        ], $overrides));
    }

    public function test_can_list_rooms(): void
    {
        $this->createRoom();

        $response = $this->get(route('room.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.room.list.index');
        $response->assertViewHas('rooms');
    }

    public function test_can_display_create_room_page(): void
    {
        $this->createDependencies();

        $response = $this->get(route('room.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.room.create.index');
        $response->assertViewHasAll(['courses', 'teachers', 'classrooms']);
    }

    public function test_can_store_a_new_room_inheriting_classroom_capacity(): void
    {
        [$course, $teacher, $classroom] = $this->createDependencies();

        $response = $this->post(route('room.store'), [
            'name' => 'Turma Laravel - Tarde',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 999,
            'shift' => 'Tarde',
            'start_time' => '14:00',
            'end_time' => '17:00',
            'start_date' => '2026-12-05',
            'end_date' => '2027-01-30',
            'days_of_week' => ['Terça-feira', 'Quinta-feira'],
        ]);

        $response->assertRedirect(route('room.index'));
        $this->assertDatabaseHas('rooms', [
            'name' => 'Turma Laravel - Tarde',
            'classroom_id' => $classroom->id,
            'max_capacity' => 25,
            'status' => 'Aberta',
        ]);
    }

    public function test_store_validates_required_and_time_range_fields(): void
    {
        $response = $this->post(route('room.store'), [
            'name' => '',
            'course_id' => 999,
            'teacher_id' => 999,
            'classroom_id' => 999,
            'shift' => 'Noite',
            'start_time' => '14:00',
            'end_time' => '12:00',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-01',
            'days_of_week' => [],
        ]);

        $response->assertSessionHasErrors([
            'name',
            'course_id',
            'teacher_id',
            'classroom_id',
            'shift',
            'end_time',
            'end_date',
            'days_of_week',
        ]);
    }

    public function test_can_show_room_details_and_print_students(): void
    {
        $room = $this->createRoom();

        $detailsResponse = $this->get(route('room.show', $room->id));
        $detailsResponse->assertStatus(200);
        $detailsResponse->assertViewIs('admin.room.details.index');
        $detailsResponse->assertViewHas('room');

        $printResponse = $this->get(route('room.printStudents', $room->id));
        $printResponse->assertStatus(200);
        $printResponse->assertViewIs('admin.room.details.listOfStudents');
        $printResponse->assertViewHas('room');
    }

    public function test_can_display_edit_room_page(): void
    {
        $room = $this->createRoom();

        $response = $this->get(route('room.edit', $room->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.room.edit.index');
        $response->assertViewHasAll(['room', 'courses', 'teachers', 'classrooms']);
    }

    public function test_can_update_a_room(): void
    {
        $room = $this->createRoom();
        $newClassroom = Classroom::create([
            'number_of_classroom' => 202,
            'capacity' => 40,
            'description' => 'Auditório',
        ]);

        $response = $this->put(route('room.update', $room->id), [
            'name' => 'Turma Redes - Em Curso',
            'course_id' => $room->course_id,
            'teacher_id' => $room->teacher_id,
            'classroom_id' => $newClassroom->id,
            'status' => 'Em curso',
            'shift' => 'Pós-Laboral',
            'start_time' => '18:00',
            'end_time' => '20:30',
            'start_date' => '2026-12-01',
            'end_date' => '2027-03-01',
            'days_of_week' => ['Segunda-feira', 'Sábado'],
        ]);

        $response->assertRedirect(route('room.index'));
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'name' => 'Turma Redes - Em Curso',
            'classroom_id' => $newClassroom->id,
            'max_capacity' => 40,
            'status' => 'Em curso',
            'shift' => 'Pós-Laboral',
        ]);
    }

    public function test_can_delete_a_room(): void
    {
        $room = $this->createRoom();

        $response = $this->delete(route('room.destroy', $room->id));

        $response->assertRedirect(route('room.index'));
        $this->assertSoftDeleted('rooms', [
            'id' => $room->id,
        ]);
    }

    public function test_can_view_class_rosters_filter_confirmed_and_export_csv(): void
    {
        $room = $this->createRoom();

        $confirmedEnrollment = Enrollment::create([
            'name' => 'Ana Confirmada',
            'email' => 'ana.confirmada@example.com',
            'phone' => '923100100',
            'number_of_identify' => '001000111LA045',
            'shift' => 'Manhã',
            'status' => 'Matriculado',
            'date' => now(),
            'course_id' => $room->course_id,
        ]);

        $pendingEnrollment = Enrollment::create([
            'name' => 'Bruno Pendente',
            'email' => 'bruno.pendente@example.com',
            'phone' => '923200200',
            'number_of_identify' => '002000222LA045',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $room->course_id,
        ]);

        Registration::create([
            'enrollment_id' => $confirmedEnrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_ACTIVE,
            'confirmed_at' => now(),
        ]);

        Registration::create([
            'enrollment_id' => $pendingEnrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ]);

        $this->get(route('room.index', ['course_id' => $room->course_id, 'shift' => 'Manhã']))
            ->assertStatus(200)
            ->assertViewIs('admin.room.list.index')
            ->assertSee($room->name);

        // Lista oficial mostra apenas confirmados por padrão
        $this->get(route('room.printStudents', $room->id))
            ->assertStatus(200)
            ->assertSee('Ana Confirmada')
            ->assertDontSee('Bruno Pendente');

        // Lista completa com filter=todos mostra ambos
        $this->get(route('room.printStudents', ['id' => $room->id, 'filter' => 'todos']))
            ->assertStatus(200)
            ->assertSee('Ana Confirmada')
            ->assertSee('Bruno Pendente');

        // Exportação CSV
        $csvResponse = $this->get(route('room.exportStudents', $room->id));
        $csvResponse->assertStatus(200);
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Ana Confirmada', $csvContent);
        $this->assertStringNotContainsString('Bruno Pendente', $csvContent);
    }
}
