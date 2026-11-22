<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createDependencies(): array
    {
        $course = Course::create([
            'name' => 'Desenvolvimento Web',
            'description' => 'Curso completo',
            'duration' => 60,
            'status' => true,
            'value' => 30000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'Pedro Manuel',
            'number_of_identify' => '000444555LA042',
            'email' => 'pedro@example.com',
            'gender' => 'Masculino',
            'specialization' => 'Programação',
            'phone' => '923555666',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 110,
            'capacity' => 20,
            'description' => 'Laboratório Web',
        ]);

        $room = Room::create([
            'name' => 'Turma Web - Manhã',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 20,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'days_of_week' => ['Segunda-feira', 'Quarta-feira'],
        ]);

        $enrollment = Enrollment::create([
            'name' => 'Joana Ferreira',
            'email' => 'joana@example.com',
            'phone' => '924777888',
            'number_of_identify' => '007111222LA045',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $course->id,
        ]);

        return [$course, $room, $enrollment];
    }

    private function createRegistration(array $overrides = []): Registration
    {
        [, $room, $enrollment] = $this->createDependencies();

        return Registration::create(array_merge([
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-22',
            'status' => 'Activa',
            'notes' => 'Matrícula confirmada',
        ], $overrides));
    }

    public function test_can_list_registrations(): void
    {
        $this->createRegistration();

        $response = $this->get(route('registration.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.registration.list.index');
        $response->assertViewHas('registrations');
    }

    public function test_can_display_create_registration_page(): void
    {
        $this->createDependencies();

        $response = $this->get(route('registration.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.registration.create.index');
        $response->assertViewHasAll(['enrollments', 'rooms']);
    }

    public function test_can_store_registration_with_room_and_academic_year(): void
    {
        [, $room, $enrollment] = $this->createDependencies();

        $response = $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026/2027',
            'registration_date' => '2026-11-22',
            'status' => 'Activa',
            'notes' => 'Primeira matrícula',
        ]);

        $response->assertRedirect(route('registration.index'));
        $this->assertDatabaseHas('registrations', [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026/2027',
            'status' => 'Activa',
        ]);
        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'status' => 'Matriculado',
        ]);
    }

    public function test_can_show_edit_update_and_delete_registration(): void
    {
        $registration = $this->createRegistration();

        $this->get(route('registration.show', $registration->id))
            ->assertStatus(200)
            ->assertViewIs('admin.registration.details.index');

        $this->get(route('registration.edit', $registration->id))
            ->assertStatus(200)
            ->assertViewIs('admin.registration.edit.index');

        $this->put(route('registration.update', $registration->id), [
            'enrollment_id' => $registration->enrollment_id,
            'room_id' => $registration->room_id,
            'academic_year' => '2027',
            'registration_date' => '2026-11-22',
            'status' => 'Concluída',
            'notes' => 'Finalizada',
        ])->assertRedirect(route('registration.index'));

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'academic_year' => '2027',
            'status' => 'Concluída',
        ]);

        $this->delete(route('registration.destroy', $registration->id))
            ->assertRedirect(route('registration.index'));

        $this->assertSoftDeleted('registrations', [
            'id' => $registration->id,
        ]);
    }
}
