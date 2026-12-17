<?php

namespace App\Console\Commands;

use App\Mail\TestMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Comando Artisan para validar o disparo de emails a partir do terminal (`mail:test`).
 *
 * Exemplo de utilização: `php artisan mail:test destinatario@exemplo.com`.
 */
class SendTestEmailCommand extends Command
{
    /** Assinatura do comando na linha de comandos. */
    protected $signature = 'mail:test {email : Endereço de email de destino para o teste}';

    /** Descrição do comando exibida em `php artisan list`. */
    protected $description = 'Envia um email de teste para validar a configuração actual de envio (SMTP / Log / Mailpit)';

    /**
     * Executa o envio do email de teste e apresenta o resultado no terminal.
     */
    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("O endereço '{$email}' não é um email válido.");

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default', 'log');
        $sentAt = now()->format('d/m/Y H:i:s');

        $this->info("A enviar email de teste para {$email} usando o driver '{$mailer}'...");

        try {
            Mail::to($email)->send(new TestMail($mailer, $sentAt));
        } catch (Throwable $exception) {
            $this->error('Falha ao enviar o email de teste: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Email de teste disparado com sucesso!');

        if ($mailer === 'log') {
            $this->line('Como MAIL_MAILER=log está activo, consulte o conteúdo em storage/logs/laravel.log.');
        }

        return self::SUCCESS;
    }
}
