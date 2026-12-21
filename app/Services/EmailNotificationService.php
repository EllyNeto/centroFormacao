<?php

namespace App\Services;

use App\Mail\ContactMessageMail;
use App\Mail\EnrollmentConfirmationMail;
use App\Mail\PaymentConfirmedMail;
use App\Mail\RegistrationConfirmedMail;
use App\Mail\TeacherRegisteredMail;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Teacher;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Serviço Centralizado de Disparo de Emails (`EmailNotificationService`).
 *
 * Encapsula o envio de notificações por email do Centro de Formação
 * (pré-inscrição, confirmação de pagamento, confirmação de matrícula e contactos do site),
 * garantindo carregamento prévio das relações necessárias e tratamento seguro de falhas SMTP
 * para nunca interromper operações académicas ou financeiras já persistidas.
 */
class EmailNotificationService
{
    /**
     * Envia o email de confirmação de pré-inscrição / candidatura ao candidato.
     */
    public function sendEnrollmentConfirmation(Enrollment $enrollment): bool
    {
        if (empty($enrollment->email)) {
            return false;
        }

        $enrollment->loadMissing('course');

        return $this->deliverSafely(
            recipient: $enrollment->email,
            mailable: new EnrollmentConfirmationMail($enrollment),
            context: [
                'event' => 'enrollment.confirmation',
                'enrollment_id' => $enrollment->id,
                'code' => $enrollment->formattedCode(),
            ],
        );
    }

    /**
     * Envia o email de confirmação de pagamento e recibo ao candidato/formando.
     */
    public function sendPaymentConfirmed(Payment $payment): bool
    {
        $payment->loadMissing(['enrollment.course', 'enrollment.payments', 'registration.room']);

        $recipient = $payment->enrollment?->email;
        if (empty($recipient)) {
            return false;
        }

        return $this->deliverSafely(
            recipient: $recipient,
            mailable: new PaymentConfirmedMail($payment),
            context: [
                'event' => 'payment.confirmed',
                'payment_id' => $payment->id,
                'invoice_number' => $payment->invoice_number,
                'receipt_number' => $payment->receipt_number,
            ],
        );
    }

    /**
     * Envia o email de confirmação de matrícula com nº de estudante e detalhes da turma.
     */
    public function sendRegistrationConfirmed(Registration $registration): bool
    {
        $registration->loadMissing(['enrollment.course', 'room.teacher', 'room.classroom']);

        $recipient = $registration->enrollment?->email;
        if (empty($recipient)) {
            return false;
        }

        return $this->deliverSafely(
            recipient: $recipient,
            mailable: new RegistrationConfirmedMail($registration),
            context: [
                'event' => 'registration.confirmed',
                'registration_id' => $registration->id,
                'code' => $registration->formattedCode(),
                'student_number' => $registration->student_number,
            ],
        );
    }

    /**
     * Envia o email de confirmação de cadastro ao formador recém-registado.
     */
    public function sendTeacherRegistered(Teacher $teacher): bool
    {
        if (empty($teacher->email)) {
            return false;
        }

        return $this->deliverSafely(
            recipient: $teacher->email,
            mailable: new TeacherRegisteredMail($teacher),
            context: [
                'event' => 'teacher.registered',
                'teacher_id' => $teacher->id,
                'teacher_name' => $teacher->name,
            ],
        );
    }

    /**
     * Envia para o endereço institucional da secretaria uma mensagem submetida no formulário de contactos.
     *
     * @param  array{name: string, email: string, phone: string|null, subject: string, message: string}  $payload
     */
    public function sendContactMessage(array $payload): bool
    {
        $recipient = (string) (config('mail.contact_address') ?: config('mail.from.address', ''));
        if ($recipient === '') {
            Log::warning('Endereço de destino MAIL_CONTACT_ADDRESS/MAIL_FROM_ADDRESS não configurado.');

            return false;
        }

        return $this->deliverSafely(
            recipient: $recipient,
            mailable: new ContactMessageMail($payload),
            context: [
                'event' => 'site.contact',
                'sender_email' => $payload['email'],
                'subject' => $payload['subject'],
            ],
        );
    }

    /**
     * Executa o disparo do Mailable com captura de excepções e registo estruturado em log.
     *
     * @param  array<string, mixed>  $context
     */
    private function deliverSafely(string $recipient, Mailable $mailable, array $context = []): bool
    {
        try {
            Mail::to($recipient)->send($mailable);

            return true;
        } catch (Throwable $exception) {
            Log::error('Falha ao disparar email do Centro de Formação.', [
                'recipient' => $recipient,
                'mailable' => $mailable::class,
                'mailer' => config('mail.default'),
                'error' => $exception->getMessage(),
                ...$context,
            ]);

            return false;
        }
    }
}
