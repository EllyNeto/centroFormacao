<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_domain_model_factories_create_valid_records(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->active()->create();
        $classroom = Classroom::factory()->create();
        $teacher = Teacher::factory()->create();
        $room = Room::factory()->ongoing()->for($course)->for($teacher)->for($classroom)->create();
        $enrollment = Enrollment::factory()->for($course)->withDiscount(5000.00, 'Bolsa teste', $admin)->create();
        $registration = Registration::factory()->active()->for($enrollment)->for($room)->create();
        $payment = Payment::factory()->confirmed($admin)->for($enrollment)->for($registration)->create();

        $this->assertTrue($course->exists);
        $this->assertTrue($classroom->exists);
        $this->assertTrue($teacher->exists);
        $this->assertTrue($room->exists);
        $this->assertSame('5000.00', $enrollment->discount_amount);
        $this->assertSame(Registration::STATUS_ACTIVE, $registration->status);
        $this->assertNotNull($registration->student_number);
        $this->assertSame(Payment::STATUS_CONFIRMED, $payment->status);
        $this->assertNotNull($payment->receipt_number);
    }

    public function test_demo_data_seeder_populates_consistent_domain_data_and_is_idempotent(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(7, Course::count());
        $this->assertSame(6, Classroom::count());
        $this->assertSame(6, Teacher::count());
        $this->assertSame(8, Room::count());
        $this->assertSame(27, Enrollment::count());
        $this->assertSame(23, Registration::count());
        $this->assertGreaterThanOrEqual(25, Payment::count());

        // Verifica cobertura de todos os estados de matrícula e pagamento.
        foreach (Registration::STATUSES as $status) {
            $this->assertTrue(
                Registration::where('status', $status)->exists(),
                "Esperava-se pelo menos uma matrícula no estado {$status}."
            );
        }

        foreach (Payment::ALL_STATUSES as $status) {
            $this->assertTrue(
                Payment::where('status', $status)->exists(),
                "Esperava-se pelo menos um pagamento no estado {$status}."
            );
        }

        // Verifica que o formando recorrente (mesmo BI em 2 cursos) reutiliza o mesmo nº oficial de estudante.
        $returningNumbers = Registration::query()
            ->whereHas('enrollment', fn ($query) => $query->where('number_of_identify', '008100102BG042'))
            ->pluck('student_number')
            ->filter()
            ->unique()
            ->values();

        $this->assertCount(1, $returningNumbers);

        // Verifica idempotência ao executar o seeder uma segunda vez.
        $snapshot = [
            'users' => User::count(),
            'courses' => Course::count(),
            'classrooms' => Classroom::count(),
            'teachers' => Teacher::count(),
            'rooms' => Room::count(),
            'enrollments' => Enrollment::count(),
            'registrations' => Registration::count(),
            'payments' => Payment::count(),
        ];

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($snapshot, [
            'users' => User::count(),
            'courses' => Course::count(),
            'classrooms' => Classroom::count(),
            'teachers' => Teacher::count(),
            'rooms' => Room::count(),
            'enrollments' => Enrollment::count(),
            'registrations' => Registration::count(),
            'payments' => Payment::count(),
        ]);
    }

    public function test_core_pages_render_successfully_with_demo_data(): void
    {
        $this->seed(DemoDataSeeder::class);

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $routes = [
            'dashboard.index',
            'course.index',
            'classroom.index',
            'teacher.index',
            'room.index',
            'enrollment.index',
            'registration.index',
            'payment.index',
            'report.courseAdoption',
            'user.index',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk();
        }
    }
}
