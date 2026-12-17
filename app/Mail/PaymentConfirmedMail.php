<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email de Confirmação de Pagamento e Emissão de Recibo (`PaymentConfirmedMail`).
 *
 * Enviado ao candidato/formando quando um pagamento é confirmado pela tesouraria,
 * informando o número da factura, o recibo emitido, o valor pago e o saldo restante.
 */
class PaymentConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Inicializa o email com o pagamento confirmado.
     */
    public function __construct(
        public readonly Payment $payment,
    ) {}

    /**
     * Define o cabeçalho (assunto) da mensagem de email.
     */
    public function envelope(): Envelope
    {
        $documentRef = $this->payment->receipt_number ?: $this->payment->invoice_number;

        return new Envelope(
            subject: "Pagamento Confirmado ({$documentRef}) — Centro de Formação",
        );
    }

    /**
     * Define a vista Blade que renderiza o corpo HTML do email.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-confirmed',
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
