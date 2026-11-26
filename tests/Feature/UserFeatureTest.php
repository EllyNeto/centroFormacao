<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Testes de Funcionalidade para Gestão Interna de Utilizadores, Níveis de Acesso (RBAC)
 * e Aprovação de Pedidos de Acesso.
 */
class UserFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create([
            'name' => 'Administrador Principal',
            'email' => 'admin@academia.ao',
        ]);
        $this->actingAs($this->admin);
    }

    public function test_admin_can_list_users_with_roles_and_pending_access_requests(): void
    {
        User::factory()->editor()->create(['name' => 'Carla Editora', 'email' => 'carla@academia.ao']);
        User::factory()->viewer()->create(['name' => 'Diogo Visualizador', 'email' => 'diogo@academia.ao']);

        AccessRequest::create([
            'name' => 'Bruno Candidato',
            'email' => 'bruno@academia.ao',
            'department_or_role' => 'Tesouraria',
            'status' => AccessRequest::STATUS_PENDING,
        ]);

        $this->get(route('user.index'))
            ->assertStatus(200)
            ->assertViewIs('admin.user.list.index')
            ->assertSee('Carla Editora')
            ->assertSee('Editor')
            ->assertSee('Diogo Visualizador')
            ->assertSee('Visualizador')
            ->assertSee('Bruno Candidato');
    }

    public function test_admin_can_create_users_with_admin_editor_or_viewer_role_and_approve_request(): void
    {
        $accessRequest = AccessRequest::create([
            'name' => 'Sofia Mendes',
            'email' => 'sofia@academia.ao',
            'department_or_role' => 'Secretaria',
            'status' => AccessRequest::STATUS_PENDING,
        ]);

        $this->post(route('user.store'), [
            'name' => 'Sofia Mendes',
            'email' => 'sofia@academia.ao',
            'role' => User::ROLE_EDITOR,
            'password' => 'Academia@2026',
            'password_confirmation' => 'Academia@2026',
            'access_request_id' => $accessRequest->id,
        ])->assertRedirect(route('user.index'));

        $editor = User::where('email', 'sofia@academia.ao')->firstOrFail();
        $this->assertSame(User::ROLE_EDITOR, $editor->role);
        $this->assertTrue(Hash::check('Academia@2026', $editor->password));

        $accessRequest->refresh();
        $this->assertSame(AccessRequest::STATUS_APPROVED, $accessRequest->status);

        // Também pode criar Visualizador e outro Administrador
        $this->post(route('user.store'), [
            'name' => 'Auditor Leitura',
            'email' => 'auditor@academia.ao',
            'role' => User::ROLE_VIEWER,
            'password' => 'Academia@2026',
            'password_confirmation' => 'Academia@2026',
        ])->assertRedirect(route('user.index'));

        $this->post(route('user.store'), [
            'name' => 'Segundo Admin',
            'email' => 'admin2@academia.ao',
            'role' => User::ROLE_ADMIN,
            'password' => 'Academia@2026',
            'password_confirmation' => 'Academia@2026',
        ])->assertRedirect(route('user.index'));

        $this->assertDatabaseHas('users', ['email' => 'auditor@academia.ao', 'role' => User::ROLE_VIEWER]);
        $this->assertDatabaseHas('users', ['email' => 'admin2@academia.ao', 'role' => User::ROLE_ADMIN]);
    }

    public function test_admin_can_update_another_users_role_but_cannot_demote_self(): void
    {
        $user = User::factory()->viewer()->create([
            'name' => 'António',
            'email' => 'antonio@academia.ao',
            'password' => 'Antiga@2026',
        ]);

        $this->put(route('user.update', $user->id), [
            'name' => 'António Editor',
            'email' => 'antonio.novo@academia.ao',
            'role' => User::ROLE_EDITOR,
        ])->assertRedirect(route('user.index'));

        $user->refresh();
        $this->assertSame('António Editor', $user->name);
        $this->assertSame(User::ROLE_EDITOR, $user->role);
        $this->assertTrue(Hash::check('Antiga@2026', $user->password));

        // O próprio admin não pode despromover-se
        $this->put(route('user.update', $this->admin->id), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => User::ROLE_VIEWER,
        ])->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_ADMIN, $this->admin->fresh()->role);
    }

    public function test_editor_can_manage_operational_modules_but_cannot_access_user_management(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->get(route('dashboard.index'))->assertStatus(200);
        $this->actingAs($editor)->get(route('course.create'))->assertStatus(200);
        $this->actingAs($editor)->post(route('course.store'), [
            'name' => 'Curso pelo Editor',
            'description' => 'Descrição',
            'duration' => 40,
            'status' => 1,
            'value' => 20000,
        ])->assertRedirect(route('course.index'));

        // Bloqueado na gestão de utilizadores
        $this->actingAs($editor)->get(route('user.index'))->assertStatus(403);
        $this->actingAs($editor)->get(route('user.create'))->assertStatus(403);
        $this->actingAs($editor)->post(route('user.store'), [
            'name' => 'Tentativa',
            'email' => 'tentativa@academia.ao',
            'role' => User::ROLE_ADMIN,
            'password' => 'Academia@2026',
            'password_confirmation' => 'Academia@2026',
        ])->assertStatus(403);
    }

    public function test_viewer_can_read_modules_and_reports_but_is_blocked_from_all_write_actions(): void
    {
        $viewer = User::factory()->viewer()->create();
        $course = Course::create([
            'name' => 'Curso Existente',
            'description' => 'Teste',
            'duration' => 30,
            'status' => true,
            'value' => 15000,
        ]);

        // Leitura permitida
        $this->actingAs($viewer)->get(route('dashboard.index'))->assertStatus(200);
        $this->actingAs($viewer)->get(route('course.index'))->assertStatus(200);
        $this->actingAs($viewer)->get(route('course.show', $course->id))->assertStatus(200);
        $this->actingAs($viewer)->get(route('report.courseAdoption'))->assertStatus(200);

        // Escrita e gestão de utilizadores bloqueadas com 403
        $this->actingAs($viewer)->get(route('course.create'))->assertStatus(403);
        $this->actingAs($viewer)->post(route('course.store'), [
            'name' => 'Bloqueado',
            'duration' => 20,
            'status' => 1,
            'value' => 10000,
        ])->assertStatus(403);
        $this->actingAs($viewer)->delete(route('course.destroy', $course->id))->assertStatus(403);
        $this->actingAs($viewer)->get(route('payment.create'))->assertStatus(403);
        $this->actingAs($viewer)->get(route('user.index'))->assertStatus(403);
    }

    public function test_admin_cannot_delete_own_account_but_can_delete_other_users(): void
    {
        $this->delete(route('user.destroy', $this->admin->id))
            ->assertRedirect(route('user.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

        $other = User::factory()->editor()->create(['email' => 'outro@academia.ao']);

        $this->delete(route('user.destroy', $other->id))
            ->assertRedirect(route('user.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $other->id]);
    }

    public function test_admin_can_reject_pending_access_request(): void
    {
        $accessRequest = AccessRequest::create([
            'name' => 'Pedido Inválido',
            'email' => 'invalido@example.com',
            'status' => AccessRequest::STATUS_PENDING,
        ]);

        $this->post(route('user.rejectAccessRequest', $accessRequest->id))
            ->assertRedirect(route('user.index'))
            ->assertSessionHas('success');

        $this->assertSame(AccessRequest::STATUS_REJECTED, $accessRequest->fresh()->status);
    }

    public function test_viewer_does_not_see_write_actions_on_any_detail_page_and_gets_403_on_write_routes(): void
    {
        $viewer = User::factory()->viewer()->create(['email' => 'leitor-detalhes@academia.ao']);

        $course = Course::create([
            'name' => 'Curso Auditoria',
            'description' => 'Descrição',
            'duration' => 40,
            'status' => true,
            'value' => 30000.00,
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 301,
            'capacity' => 20,
            'description' => 'Sala Auditoria',
        ]);

        $teacher = Teacher::create([
            'name' => 'Formador Auditoria',
            'number_of_identify' => '001122334LA099',
            'email' => 'formador.auditoria@academia.ao',
            'gender' => 'Masculino',
            'specialization' => 'TI',
            'phone' => '923100200',
        ]);

        $room = Room::create([
            'name' => 'Turma Auditoria',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 20,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'days_of_week' => ['Segunda-feira'],
        ]);

        $enrollment = Enrollment::create([
            'name' => 'Formando Auditoria',
            'email' => 'formando.auditoria@academia.ao',
            'phone' => '924100200',
            'number_of_identify' => '009988776LA045',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $course->id,
        ]);

        $registration = Registration::create([
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ]);

        $payment = Payment::create([
            'invoice_number' => 'FT-2026-0888',
            'reference' => 'REC-20261123-8888',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 15000.00,
            'payment_method' => 'Dinheiro',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_PENDING,
        ]);

        // Nenhuma vista de detalhe pode expor links/formulários de escrita ao viewer
        $this->actingAs($viewer)->get(route('course.show', $course->id))
            ->assertStatus(200)
            ->assertDontSee(route('course.edit', $course->id));

        $this->actingAs($viewer)->get(route('classroom.show', $classroom->id))
            ->assertStatus(200)
            ->assertDontSee(route('classroom.edit', $classroom->id));

        $this->actingAs($viewer)->get(route('teacher.show', $teacher->id))
            ->assertStatus(200)
            ->assertDontSee(route('teacher.edit', $teacher->id));

        $this->actingAs($viewer)->get(route('room.show', $room->id))
            ->assertStatus(200)
            ->assertDontSee(route('room.edit', $room->id))
            ->assertDontSee(route('registration.create'));

        $this->actingAs($viewer)->get(route('enrollment.show', $enrollment->id))
            ->assertStatus(200)
            ->assertDontSee(route('enrollment.edit', $enrollment->id))
            ->assertDontSee(route('payment.create'));

        $this->actingAs($viewer)->get(route('registration.show', $registration->id))
            ->assertStatus(200)
            ->assertDontSee(route('registration.edit', $registration->id))
            ->assertDontSee(route('registration.confirm', $registration->id))
            ->assertDontSee(route('payment.confirm', $payment->id));

        $this->actingAs($viewer)->get(route('payment.show', $payment->id))
            ->assertStatus(200)
            ->assertDontSee(route('payment.edit', $payment->id))
            ->assertDontSee(route('payment.confirm', $payment->id));

        // Endpoints de escrita devolvem 403
        $this->actingAs($viewer)->post(route('payment.confirm', $payment->id))->assertStatus(403);
        $this->actingAs($viewer)->get(route('payment.edit', $payment->id))->assertStatus(403);
        $this->actingAs($viewer)->put(route('payment.update', $payment->id), [])->assertStatus(403);
        $this->actingAs($viewer)->delete(route('payment.destroy', $payment->id))->assertStatus(403);
        $this->actingAs($viewer)->post(route('registration.confirm', $registration->id))->assertStatus(403);
    }
}
