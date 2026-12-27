<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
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
        $room = Room::factory()->ongoing()->withShift('Noite')->for($course)->for($teacher)->for($classroom)->create();
        $enrollment = Enrollment::factory()->forCourse($course)->withShift('Noite')->withDiscount(5000.00, 'Bolsa teste', $admin)->create();
        $registration = Registration::factory()->active()->for($enrollment)->for($room)->create();
        $disabledRegistration = Registration::factory()->disabled()->for($enrollment)->for($room)->create();
        $payment = Payment::factory()->confirmed($admin)->for($enrollment)->for($registration)->create();
        $activityLog = ActivityLog::factory()->authLogin($admin)->create();

        $this->assertTrue($course->exists);
        $this->assertTrue($classroom->exists);
        $this->assertTrue($teacher->exists);
        $this->assertTrue($room->exists);
        $this->assertSame('Noite', $room->shift);
        $this->assertSame((float) $course->value, (float) $enrollment->course_fee);
        $this->assertSame('5000.00', $enrollment->discount_amount);
        $this->assertSame(Registration::STATUS_ACTIVE, $registration->status);
        $this->assertMatchesRegularExpression('/^MAT-\d{4}-\d{6}$/', (string) $registration->registration_code);
        $this->assertNotNull($registration->student_number);
        $this->assertSame(Registration::STATUS_DISABLED, $disabledRegistration->status);
        $this->assertMatchesRegularExpression('/^MAT-\d{4}-\d{6}$/', (string) $disabledRegistration->registration_code);
        $this->assertSame(Payment::STATUS_CONFIRMED, $payment->status);
        $this->assertNotNull($payment->receipt_number);
        $this->assertTrue($activityLog->exists);
        $this->assertSame($admin->name, $activityLog->user_name);
    }

    public function test_demo_data_seeder_populates_consistent_domain_data_and_is_idempotent(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(7, Course::count());
        $this->assertSame(3, Course::where('status', true)->where('duration_unit', Course::DURATION_UNIT_MONTHS)->count());
        $this->assertSame(3, Course::where('status', true)->where('duration_unit', Course::DURATION_UNIT_WEEKS)->count());
        $this->assertSame(6, Classroom::count());
        $this->assertSame(6, Teacher::count());
        $this->assertSame(8, Room::count());
        $this->assertSame(27, Enrollment::count());
        $this->assertSame(23, Registration::count());
        $this->assertSame(0, Registration::whereNull('registration_code')->count());
        $this->assertGreaterThanOrEqual(25, Payment::count());
        $this->assertGreaterThanOrEqual(6, ActivityLog::count());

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
            'activity_logs' => ActivityLog::count(),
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
            'activity_logs' => ActivityLog::count(),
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
            'student.index',
            'payment.index',
            'report.courseAdoption',
            'user.index',
            'activity-log.index',
        ];

        foreach ($routes as $routeName) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk();
        }
    }
}
