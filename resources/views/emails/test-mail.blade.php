{{-- Template de Email: Teste de Configuração SMTP (emails/test-mail.blade.php) --}}
@extends('emails.layout')

@section('title', 'Teste de Disparo de Emails')
@section('header_subtitle', 'Verificação de Configuração de Envio de Emails')

@section('content')
    <p style="margin-top:0;">Olá,</p>

    <p>
        Este é um email de teste enviado pelo sistema do <strong>Centro de Formação</strong> para confirmar
        que a configuração de disparo de emails está a funcionar correctamente.
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse; margin:18px 0;">
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b; width:40%;">Driver / Mailer Activo</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $mailerName }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Data e Hora do Disparo</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $sentAt }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Aplicação</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ config('app.name', 'Centro de Formação') }}</td>
        </tr>
    </table>

    <p style="margin-bottom:0;">
        Se recebeu esta mensagem, o servidor de emails encontra-se operacional!
    </p>
@endsection
