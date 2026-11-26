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

class DashboardFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_dashboard_renders_real_metrics_and_chart_data(): void
    {
        $course = Course::create([
            'name' => 'Curso de PHP',
            'description' => 'Backend moderno',
            'duration' => 50,
            'status' => true,
            'value' => 25000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'Lucas Silva',
            'number_of_identify' => '000777888LA042',
            'email' => 'lucas@example.com',
            'gender' => 'Masculino',
            'specialization' => 'PHP',
            'phone' => '923000999',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 101,
            'capacity' => 20,
            'description' => 'Sala 1',
        ]);

        $room = Room::create([
            'name' => 'Turma PHP T1',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 20,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'days_of_week' => ['Segunda-feira', 'Quarta-feira'],
        ]);

        $enrollment = Enrollment::create([
            'name' => 'Rita Santos',
            'email' => 'rita@example.com',
            'phone' => '924111333',
            'number_of_identify' => '008999000LA045',
            'gender' => 'Feminino',
            'shift' => 'Manhã',
            'status' => 'Matriculado',
            'date' => now(),
            'course_id' => $course->id,
        ]);

        Registration::create([
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => (string) now()->year,
            'registration_date' => now()->toDateString(),
            'status' => 'Activa',
        ]);

        $response = $this->get(route('dashboard.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.dashboard.index');
        $response->assertViewHas('totalCourses', 1);
        $response->assertViewHas('totalClassrooms', 1);
        $response->assertViewHas('totalTeachers', 1);
        $response->assertViewHas('totalRooms', 1);
        $response->assertViewHas('totalEnrollments', 1);
        $response->assertViewHas('totalRegistrations', 1);
        $response->assertViewHas('conversionRate', 100.0);
        $response->assertViewHas('genderStats', function (array $stats): bool {
            return $stats['female_count'] === 1
                && $stats['male_count'] === 0
                && $stats['female_percentage'] === 100.0;
        });
        $response->assertViewHas('chartData');
        $response->assertSee('Evolução Académica (6 Meses)');
        $response->assertSee('Distribuição por Género');
    }
}
