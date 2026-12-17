<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email de Confirmação de Matrícula (`RegistrationConfirmedMail`).
 *
 * Enviado ao formando quando a matrícula é activada/confirmada, disponibilizando
 * o código de matrícula, número oficial de estudante, turma, sala, formador e horário.
 */
class RegistrationConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Inicializa o email com a matrícula confirmada.
     */
    public function __construct(
        public readonly Registration $registration,
    ) {}

    /**
     * Define o cabeçalho (assunto) da mensagem de email.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Matrícula Confirmada ({$this->registration->formattedCode()}) — Centro de Formação",
        );
    }

    /**
     * Define a vista Blade que renderiza o corpo HTML do email.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-confirmed',
        );
    }

    /**
     * Anexos opcionais da mensagem.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
