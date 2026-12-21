<?php

namespace Tests\Unit;

use App\Mail\ContactMessageMail;
use App\Mail\EnrollmentConfirmationMail;
use App\Mail\PaymentConfirmedMail;
use App\Mail\RegistrationConfirmedMail;
use App\Mail\TeacherRegisteredMail;
use App\Mail\TestMail;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Services\EmailNotificationService;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailMailableUnitTest extends TestCase
{
    public function test_enrollment_confirmation_mail_renders_expected_content(): void
    {
        $course = new Course([
            'name' => 'Desenvolvimento Web Laravel',
            'duration' => 60,
            'value' => 45000.00,
            'status' => true,
        ]);

        $enrollment = new Enrollment([
            'name' => 'Ana Silva',
            'email' => 'ana.silva@example.com',
            'phone' => '923111222',
            'number_of_identify' => '001234567LA042',
            'gender' => 'Feminino',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'course_fee' => 45000.00,
            'discount_amount' => 0,
        ]);
        $enrollment->id = 7;
        $enrollment->setRelation('course', $course);

        $mailable = new EnrollmentConfirmationMail($enrollment);

        $mailable->assertHasSubject('Confirmação de Inscrição (INS-0007) — Centro de Formação');
        $mailable->assertSeeInHtml('Ana Silva');
        $mailable->assertSeeInHtml('INS-0007');
        $mailable->assertSeeInHtml('Desenvolvimento Web Laravel');
        $mailable->assertSeeInHtml('45.000,00 Kz');
    }

    public function test_payment_confirmed_mail_renders_receipt_and_balance(): void
    {
        $course = new Course(['name' => 'Redes de Computadores', 'value' => 30000.00]);
        $enrollment = new Enrollment([
            'name' => 'Carlos Mendes',
            'email' => 'carlos@example.com',
            'course_fee' => 30000.00,
            'discount_amount' => 0,
        ]);
        $enrollment->setRelation('course', $course);

        $payment = new Payment([
            'invoice_number' => 'FAT-2026-0001',
            'receipt_number' => 'REC-2026-0001',
            'amount' => 30000.00,
            'payment_method' => 'Transferência',
            'payment_type' => Payment::TYPE_TUITION,
            'status' => Payment::STATUS_CONFIRMED,
        ]);
        $enrollment->setRelation('payments', collect([$payment]));
        $payment->setRelation('enrollment', $enrollment);

        $mailable = new PaymentConfirmedMail($payment);

        $mailable->assertHasSubject('Pagamento Confirmado (REC-2026-0001) — Centro de Formação');
        $mailable->assertSeeInHtml('Carlos Mendes');
        $mailable->assertSeeInHtml('FAT-2026-0001');
        $mailable->assertSeeInHtml('REC-2026-0001');
        $mailable->assertSeeInHtml('30.000,00 Kz');
    }

    public function test_registration_confirmed_mail_renders_student_number_and_room_details(): void
    {
        $course = new Course(['name' => 'Gestão de Projectos']);
        $teacher = new Teacher(['name' => 'Prof. João Pedro']);
        $classroom = new Classroom(['number_of_classroom' => 104]);
        $room = new Room([
            'name' => 'Turma GP-01',
            'shift' => 'Tarde',
            'start_time' => '14:00:00',
            'end_time' => '16:30:00',
            'days_of_week' => ['Segunda-feira', 'Quarta-feira'],
        ]);
        $room->setRelation('teacher', $teacher);
        $room->setRelation('classroom', $classroom);

        $enrollment = new Enrollment([
            'name' => 'Beatriz Costa',
            'email' => 'beatriz@example.com',
        ]);
        $enrollment->setRelation('course', $course);

        $registration = new Registration([
            'registration_code' => 'MAT-2026-482917',
            'student_number' => 'EST-2026-0015',
            'academic_year' => '2026',
            'status' => Registration::STATUS_ACTIVE,
        ]);
        $registration->setRelation('enrollment', $enrollment);
        $registration->setRelation('room', $room);

        $mailable = new RegistrationConfirmedMail($registration);

        $mailable->assertHasSubject('Matrícula Confirmada (MAT-2026-482917) — Centro de Formação');
        $mailable->assertSeeInHtml('Beatriz Costa');
        $mailable->assertSeeInHtml('EST-2026-0015');
        $mailable->assertSeeInHtml('Turma GP-01');
        $mailable->assertSeeInHtml('Prof. João Pedro');
        $mailable->assertSeeInHtml('Sala 104');
    }

    public function test_contact_message_mail_sets_reply_to_and_renders_message(): void
    {
        $payload = [
            'name' => 'Miguel Tavares',
            'email' => 'miguel@example.com',
            'phone' => '924000111',
            'subject' => 'Dúvida sobre horários',
            'message' => 'Gostaria de saber quando abre a próxima turma de informática.',
        ];

        $mailable = new ContactMessageMail($payload);

        $mailable->assertHasSubject('[Contacto Site] Dúvida sobre horários');
        $mailable->assertHasReplyTo('miguel@example.com', 'Miguel Tavares');
        $mailable->assertSeeInHtml('Miguel Tavares');
        $mailable->assertSeeInHtml('Gostaria de saber quando abre a próxima turma de informática.');
    }

    public function test_email_notification_service_dispatches_contact_and_test_mails(): void
    {
        Mail::fake();
        config()->set('mail.contact_address', 'secretaria@academia.ao');

        $service = new EmailNotificationService;

        $sent = $service->sendContactMessage([
            'name' => 'Joana Lopes',
            'email' => 'joana@example.com',
            'phone' => '923444555',
            'subject' => 'Pedido de informações',
            'message' => 'Pretendo inscrever-me no curso de gestão financeira.',
        ]);

        $this->assertTrue($sent);
        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail): bool {
            return $mail->hasTo('secretaria@academia.ao')
                && $mail->hasReplyTo('joana@example.com');
        });

        $testMail = new TestMail('log', '16/12/2026 20:00:00');
        $testMail->assertSeeInHtml('Teste de Disparo de Emails');
        $testMail->assertSeeInHtml('log');
    }

    public function test_teacher_registered_mail_renders_expected_content_and_dispatches(): void
    {
        Mail::fake();

        $teacher = new Teacher([
            'name' => 'Eng. Paulo Mateus',
            'number_of_identify' => '001234567LA045',
            'email' => 'paulo.mateus@example.com',
            'phone' => '923000111',
            'specialization' => 'Engenharia de Software',
            'specialization_2' => 'Redes de Computadores',
            'specialization_3' => null,
        ]);

        $mailable = new TeacherRegisteredMail($teacher);
        $mailable->assertHasSubject('Bem-vindo ao Corpo Docente — Centro de Formação');
        $mailable->assertSeeInHtml('Eng. Paulo Mateus');
        $mailable->assertSeeInHtml('001234567LA045');
        $mailable->assertSeeInHtml('Engenharia de Software, Redes de Computadores');

        $service = new EmailNotificationService;
        $sent = $service->sendTeacherRegistered($teacher);

        $this->assertTrue($sent);
        Mail::assertSent(TeacherRegisteredMail::class, function (TeacherRegisteredMail $mail): bool {
            return $mail->hasTo('paulo.mateus@example.com');
        });
    }
}
