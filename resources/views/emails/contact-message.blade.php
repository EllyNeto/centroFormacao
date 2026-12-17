{{-- Template de Email: Mensagem de Contacto do Site (emails/contact-message.blade.php) --}}
@extends('emails.layout')

@section('title', 'Nova Mensagem de Contacto')
@section('header_subtitle', 'Mensagem Recebida pelo Formulário de Contactos do Site')

@section('content')
    <p style="margin-top:0;">Recebeu uma nova mensagem enviada através do site institucional:</p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse; margin:18px 0;">
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b; width:30%;">Nome</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $payload['name'] }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Email</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $payload['email'] }}</td>
        </tr>
        @if (! empty($payload['phone']))
            <tr>
                <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Telefone</td>
                <td style="border-bottom:1px solid #e2e8f0;">{{ $payload['phone'] }}</td>
            </tr>
        @endif
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Assunto</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $payload['subject'] }}</td>
        </tr>
    </table>

    <div style="padding:16px 20px; background-color:#f8fafc; border-left:4px solid #1d4ed8; border-radius:4px; white-space:pre-line;">{{ $payload['message'] }}</div>

    <p style="margin-top:20px; margin-bottom:0; font-size:13px; color:#64748b;">
        Pode responder directamente a este email para contactar <strong>{{ $payload['name'] }}</strong> ({{ $payload['email'] }}).
    </p>
@endsection
