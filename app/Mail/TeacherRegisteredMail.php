<?php

namespace App\Mail;

use App\Models\Teacher;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email de Confirmação de Cadastro de Formador (`TeacherRegisteredMail`).
 *
 * Enviado ao formador após o registo na plataforma do Centro de Formação,
 * confirmando os seus dados principais e áreas de especialização.
 */
class TeacherRegisteredMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Inicializa o email com o formador recém-cadastrado.
     */
    public function __construct(
        public readonly Teacher $teacher,
    ) {}

    /**
     * Define o cabeçalho (assunto) da mensagem de email.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Bem-vindo ao Corpo Docente — Centro de Formação',
        );
    }

    /**
     * Define a vista Blade que renderiza o corpo HTML do email.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.teacher-registered',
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
