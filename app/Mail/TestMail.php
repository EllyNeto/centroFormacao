<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email de Teste de Configuração SMTP (`TestMail`).
 *
 * Utilizado pelo comando `php artisan mail:test` para validar rapidamente o envio
 * de emails após configurar as variáveis `MAIL_*` no ficheiro `.env`.
 */
class TestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Inicializa o email de teste com a data/hora do disparo e o mailer activo.
     */
    public function __construct(
        public readonly string $mailerName,
        public readonly string $sentAt,
    ) {}

    /**
     * Define o cabeçalho (assunto) do email de teste.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Teste de Disparo de Emails — Centro de Formação',
        );
    }

    /**
     * Define a vista Blade que renderiza o email de teste.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.test-mail',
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
