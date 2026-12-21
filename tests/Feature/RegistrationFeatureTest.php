<?php

namespace Tests\Feature;

use App\Mail\RegistrationConfirmedMail;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationFeatureTest extends TestCase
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

    private function createConfirmedPayment(Enrollment $enrollment, ?Registration $registration = null): Payment
    {
        return Payment::create([
            'invoice_number' => Payment::generateInvoiceNumber(2026),
            'reference' => Payment::generateReference(),
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration?->id,
            'amount' => $enrollment->course->value,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-22',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);
    }

    private function createRegistration(array $overrides = [], bool $withConfirmedPayment = true): Registration
    {
        [, $room, $enrollment] = $this->createDependencies();

        if ($withConfirmedPayment) {
            $this->createConfirmedPayment($enrollment);
        }

        return Registration::create(array_merge([
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-22',
            'status' => $withConfirmedPayment ? Registration::STATUS_ACTIVE : Registration::STATUS_PENDING,
            'confirmed_at' => $withConfirmedPayment ? now() : null,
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

    public function test_cannot_confirm_registration_without_confirmed_payment(): void
    {
        [, $room, $enrollment] = $this->createDependencies();

        $response = $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026/2027',
            'registration_date' => '2026-11-22',
            'status' => Registration::STATUS_ACTIVE,
            'notes' => 'Tentativa sem pagamento',
        ]);

        $response->assertSessionHasErrors('status');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_store_shows_clear_message_when_no_room_is_selected_or_available(): void
    {
        [, , $enrollment] = $this->createDependencies();

        $response = $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => '',
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ]);

        $response->assertSessionHasErrors([
            'room_id' => 'Cadastre uma turma primeiro.',
        ]);
    }

    public function test_can_store_pending_registration_without_payment_and_confirm_after_payment(): void
    {
        [, $room, $enrollment] = $this->createDependencies();

        $response = $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026/2027',
            'registration_date' => '2026-11-22',
            'status' => Registration::STATUS_PENDING,
            'notes' => 'Aguardando pagamento',
        ]);

        $response->assertRedirect(route('registration.index'));
        $registration = Registration::firstOrFail();

        $this->assertSame(Registration::STATUS_PENDING, $registration->status);
        $this->assertNull($registration->confirmed_at);

        // Confirmar sem pagamento deve ser bloqueado
        $this->post(route('registration.confirm', $registration->id))
            ->assertRedirect(route('registration.show', $registration->id))
            ->assertSessionHas('error');

        $this->assertSame(Registration::STATUS_PENDING, $registration->fresh()->status);

        // Após pagamento confirmado, confirmação é permitida
        $this->createConfirmedPayment($enrollment, $registration);

        $this->post(route('registration.confirm', $registration->id))
            ->assertRedirect(route('registration.show', $registration->id))
            ->assertSessionHas('success');

        $registration->refresh();
        $this->assertSame(Registration::STATUS_ACTIVE, $registration->status);
        $this->assertNotNull($registration->confirmed_at);
        $this->assertSame('Matriculado', $enrollment->fresh()->status);
    }

    public function test_can_store_registration_with_room_and_academic_year_when_paid(): void
    {
        [, $room, $enrollment] = $this->createDependencies();
        $this->createConfirmedPayment($enrollment);

        $response = $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026/2027',
            'registration_date' => '2026-11-22',
            'status' => Registration::STATUS_ACTIVE,
            'notes' => 'Primeira matrícula',
        ]);

        $response->assertRedirect(route('registration.index'));
        $this->assertDatabaseHas('registrations', [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026/2027',
            'status' => Registration::STATUS_ACTIVE,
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
            'status' => Registration::STATUS_COMPLETED,
            'notes' => 'Finalizada',
        ])->assertRedirect(route('registration.index'));

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'academic_year' => '2027',
            'status' => Registration::STATUS_COMPLETED,
        ]);

        $this->delete(route('registration.destroy', $registration->id))
            ->assertRedirect(route('registration.index'));

        $this->assertSoftDeleted('registrations', [
            'id' => $registration->id,
        ]);
    }

    public function test_confirmed_registration_store_sends_confirmation_email(): void
    {
        Mail::fake();
        [, $room, $enrollment] = $this->createDependencies();
        $this->createConfirmedPayment($enrollment);

        $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-22',
            'status' => Registration::STATUS_ACTIVE,
        ])->assertRedirect(route('registration.index'));

        Mail::assertSent(RegistrationConfirmedMail::class, function (RegistrationConfirmedMail $mail) use ($enrollment): bool {
            return $mail->hasTo($enrollment->email);
        });
    }
}
