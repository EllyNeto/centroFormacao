<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email de Mensagem de Contacto do Site (`ContactMessageMail`).
 *
 * Encaminha para a secretaria do Centro de Formação as mensagens enviadas
 * através do formulário público de contactos, configurando `replyTo` para o remetente.
 */
class ContactMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Inicializa o email com os dados validados do formulário de contactos.
     *
     * @param  array{name: string, email: string, phone: string|null, subject: string, message: string}  $payload
     */
    public function __construct(
        public readonly array $payload,
    ) {}

    /**
     * Define o assunto e o endereço de resposta (`replyTo`) para responder directamente ao visitante.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [
                new Address($this->payload['email'], $this->payload['name']),
            ],
            subject: "[Contacto Site] {$this->payload['subject']}",
        );
    }

    /**
     * Define a vista Blade que renderiza o corpo HTML da mensagem de contacto.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-message',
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
