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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Testes de Funcionalidade para o Registo de Auditoria e Logs de Utilizador (`ActivityLog`).
 */
class ActivityLogFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_guest_is_redirected_and_non_admins_receive_403_on_activity_logs(): void
    {
        $this->get(route('activity-log.index'))
            ->assertRedirect(route('login'));

        $editor = User::factory()->editor()->create();
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($editor)
            ->get(route('activity-log.index'))
            ->assertStatus(403);

        $this->actingAs($viewer)
            ->get(route('activity-log.index'))
            ->assertStatus(403);

        $this->actingAs($editor)
            ->get(route('dashboard.index'))
            ->assertStatus(200)
            ->assertDontSee('Logs de Utilizador');
    }

    public function test_admin_can_view_activity_logs_page_and_navigation_link(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Auditor']);

        $this->actingAs($admin)
            ->get(route('activity-log.index'))
            ->assertStatus(200)
            ->assertViewIs('admin.activity-log.list.index')
            ->assertSee('Histórico de Actividade dos Utilizadores')
            ->assertSee('Logs de Utilizador');
    }

    public function test_login_logout_and_password_reset_are_logged(): void
    {
        $user = User::factory()->editor()->create([
            'name' => 'Marcos Login',
            'email' => 'marcos@academia.ao',
            'password' => 'Senha@2026',
        ]);

        $this->post(route('login.store'), [
            'email' => 'marcos@academia.ao',
            'password' => 'Senha@2026',
        ])->assertRedirect(route('dashboard.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
            'module' => ActivityLog::MODULE_AUTH,
            'subject_label' => 'marcos@academia.ao',
        ]);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.logout',
            'module' => ActivityLog::MODULE_AUTH,
        ]);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'marcos@academia.ao',
            'password' => 'NovaSenha@2026',
            'password_confirmation' => 'NovaSenha@2026',
        ])->assertRedirect(route('login'));

        $resetLog = ActivityLog::where('action', 'auth.password_reset')->first();
        $this->assertNotNull($resetLog);
        $this->assertSame($user->id, $resetLog->user_id);
        $this->assertSame(ActivityLog::MODULE_AUTH, $resetLog->module);
        $this->assertStringNotContainsString('NovaSenha@2026', $resetLog->description);
    }

    public function test_user_management_and_rbac_changes_are_logged_without_exposing_passwords(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Principal']);
        $this->actingAs($admin);

        $this->post(route('user.store'), [
            'name' => 'Lúcia Santos',
            'email' => 'lucia@academia.ao',
            'role' => User::ROLE_VIEWER,
            'password' => 'Segredo@2026',
            'password_confirmation' => 'Segredo@2026',
        ])->assertRedirect(route('user.index'));

        $createdUser = User::where('email', 'lucia@academia.ao')->firstOrFail();

        $createLog = ActivityLog::where('action', 'user.created')->first();
        $this->assertNotNull($createLog);
        $this->assertSame($admin->id, $createLog->user_id);
        $this->assertSame($createdUser->id, $createLog->subject_id);
        $this->assertStringNotContainsString('Segredo@2026', $createLog->description);

        $this->put(route('user.update', $createdUser->id), [
            'name' => 'Lúcia Santos',
            'email' => 'lucia@academia.ao',
            'role' => User::ROLE_EDITOR,
            'password' => 'NovoSegredo@2026',
            'password_confirmation' => 'NovoSegredo@2026',
        ])->assertRedirect(route('user.index'));

        $roleLog = ActivityLog::where('action', 'user.role_changed')->first();
        $this->assertNotNull($roleLog);
        $this->assertSame(User::ROLE_VIEWER, $roleLog->properties['old_role'] ?? null);
        $this->assertSame(User::ROLE_EDITOR, $roleLog->properties['new_role'] ?? null);
        $this->assertTrue($roleLog->properties['password_changed'] ?? false);
        $this->assertStringNotContainsString('NovoSegredo@2026', json_encode($roleLog->properties));

        $this->delete(route('user.destroy', $createdUser->id))
            ->assertRedirect(route('user.index'));

        $deleteLog = ActivityLog::where('action', 'user.deleted')->first();
        $this->assertNotNull($deleteLog);
        $this->assertSame('Lúcia Santos', $deleteLog->subject_label);
    }

    public function test_operational_payment_and_registration_actions_are_logged(): void
    {
        $editor = User::factory()->editor()->create(['name' => 'Carla Secretaria']);
        $this->actingAs($editor);

        $course = Course::factory()->create(['name' => 'Laravel Avançado', 'value' => 50000]);
        $room = Room::factory()->create(['course_id' => $course->id, 'name' => 'Turma A']);
        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
            'name' => 'João Formando',
            'course_fee' => 50000,
        ]);

        // Criar matrícula pendente
        $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-12-09',
            'status' => Registration::STATUS_PENDING,
        ])->assertRedirect(route('registration.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'registration.created',
            'module' => ActivityLog::MODULE_REGISTRATIONS,
        ]);

        // Registar pagamento pendente, confirmar e anular
        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'payment_type' => Payment::TYPE_TUITION,
            'amount' => 50000,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-12-09',
            'status' => Payment::STATUS_PENDING,
        ]);

        $payment = Payment::latest('id')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'payment.created',
            'module' => ActivityLog::MODULE_PAYMENTS,
            'subject_label' => $payment->invoice_number,
        ]);

        $this->post(route('payment.confirm', $payment->id));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $editor->id,
            'action' => 'payment.confirmed',
            'module' => ActivityLog::MODULE_PAYMENTS,
            'subject_label' => $payment->invoice_number,
        ]);

        $this->post(route('payment.annul', $payment->id), [
            'cancellation_reason' => 'Lançamento duplicado durante testes',
        ]);

        $annulLog = ActivityLog::where('action', 'payment.annulled')->first();
        $this->assertNotNull($annulLog);
        $this->assertSame('Lançamento duplicado durante testes', $annulLog->properties['reason'] ?? null);
    }

    public function test_admin_can_filter_activity_logs_by_module_user_search_and_date(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Filtro']);
        $editor = User::factory()->editor()->create(['name' => 'Pedro Editor']);

        ActivityLog::create([
            'user_id' => $admin->id,
            'user_name' => $admin->name,
            'user_role' => $admin->role,
            'action' => 'auth.login',
            'module' => ActivityLog::MODULE_AUTH,
            'description' => 'Iniciou sessão no sistema.',
            'ip_address' => '127.0.0.1',
            'created_at' => '2026-12-08 09:00:00',
        ]);

        ActivityLog::create([
            'user_id' => $editor->id,
            'user_name' => $editor->name,
            'user_role' => $editor->role,
            'action' => 'course.created',
            'module' => ActivityLog::MODULE_COURSES,
            'subject_label' => 'Curso PHP Moderno',
            'description' => 'Registou o curso "Curso PHP Moderno".',
            'ip_address' => '10.0.0.5',
            'created_at' => '2026-12-09 14:30:00',
        ]);

        $this->actingAs($admin)
            ->get(route('activity-log.index', [
                'module' => ActivityLog::MODULE_COURSES,
                'user_id' => $editor->id,
                'search' => 'PHP Moderno',
                'date_from' => '2026-12-09',
                'date_to' => '2026-12-09',
            ]))
            ->assertStatus(200)
            ->assertSee('Curso PHP Moderno')
            ->assertSee('Pedro Editor')
            ->assertDontSee('Iniciou sessão no sistema.');
    }

    public function test_actor_name_snapshot_is_preserved_if_actor_user_is_deleted(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Principal']);
        $tempAdmin = User::factory()->admin()->create(['name' => 'Admin Temporário']);

        ActivityLog::create([
            'user_id' => $tempAdmin->id,
            'user_name' => 'Admin Temporário',
            'user_role' => User::ROLE_ADMIN,
            'action' => 'course.created',
            'module' => ActivityLog::MODULE_COURSES,
            'description' => 'Registou o curso "Redes".',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('user.destroy', $tempAdmin->id))
            ->assertRedirect(route('user.index'));

        $this->actingAs($admin)
            ->get(route('activity-log.index'))
            ->assertStatus(200)
            ->assertSee('Admin Temporário')
            ->assertSee('Registou o curso "Redes".');
    }

    public function test_academic_crud_actions_across_modules_are_logged(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create(['name' => 'Admin Académico']);
        $this->actingAs($admin);

        $this->post(route('course.store'), [
            'name' => 'Redes de Computadores',
            'description' => 'Curso prático',
            'duration' => 40,
            'status' => 1,
            'value' => 35000,
            'image' => UploadedFile::fake()->createWithContent('redes.png', (string) base64_decode(self::TINY_PNG_BASE64)),
        ])->assertRedirect(route('course.index'));

        $this->post(route('classroom.store'), [
            'number_of_classroom' => 205,
            'capacity' => 25,
            'description' => 'Sala 205',
        ])->assertRedirect(route('classroom.index'));

        $this->post(route('teacher.store'), [
            'name' => 'Eng. Mateus',
            'number_of_identify' => '001122334LA041',
            'email' => 'mateus@academia.ao',
            'gender' => 'Masculino',
            'specialization' => 'Redes',
            'phone' => '923111222',
        ])->assertRedirect(route('teacher.index'));

        $course = Course::firstOrFail();
        $classroom = Classroom::firstOrFail();
        $teacher = Teacher::firstOrFail();

        $this->post(route('room.store'), [
            'name' => 'Turma Redes Manhã',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'days_of_week' => ['Segunda-feira', 'Quarta-feira'],
        ])->assertRedirect(route('room.index'));

        $this->post(route('enrollment.store'), [
            'name' => 'Ana Candidata',
            'email' => 'ana@academia.ao',
            'phone' => '924000111',
            'number_of_identify' => '005566778LA042',
            'gender' => 'Feminino',
            'shift' => 'Manhã',
            'course_id' => $course->id,
        ])->assertRedirect(route('enrollment.index'));

        $this->assertDatabaseHas('activity_logs', ['action' => 'course.created', 'subject_label' => 'Redes de Computadores']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'classroom.created', 'subject_label' => 'Sala 205']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'teacher.created', 'subject_label' => 'Eng. Mateus']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'room.created', 'subject_label' => 'Turma Redes Manhã']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'enrollment.created', 'subject_label' => 'Ana Candidata']);
    }
}
