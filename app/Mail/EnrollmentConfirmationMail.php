<?php

namespace App\Mail;

use App\Models\Enrollment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email de Confirmação de Pré-Inscrição / Candidatura (`EnrollmentConfirmationMail`).
 *
 * Enviado ao candidato após a submissão da pré-inscrição online ou registo na secretaria,
 * contendo o código oficial da inscrição, o curso escolhido, o turno e o valor da propina.
 */
class EnrollmentConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Inicializa o email com a inscrição recém-criada.
     */
    public function __construct(
        public readonly Enrollment $enrollment,
    ) {}

    /**
     * Define o cabeçalho (assunto) da mensagem de email.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Confirmação de Pré-Inscrição ({$this->enrollment->formattedCode()}) — Centro de Formação",
        );
    }

    /**
     * Define a vista Blade que renderiza o corpo HTML do email.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.enrollment-confirmation',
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
