{{-- Template de Email: Confirmação de Inscrição (emails/enrollment-confirmation.blade.php) --}}
@extends('emails.layout')

@section('title', 'Confirmação de Inscrição')
@section('header_subtitle', 'Comprovativo de Inscrição Online')

@section('content')
    <p style="margin-top:0;">Olá, <strong>{{ $enrollment->name }}</strong>,</p>

    <p>
        Recebemos a sua Inscrição no <strong>Centro de Formação</strong>. Guarde o código abaixo para
        apresentar na secretaria aquando da confirmação do pagamento e activação da matrícula:
    </p>

    <div style="margin:22px 0; padding:16px 20px; background-color:#eff6ff; border:1px dashed #1d4ed8; border-radius:6px; text-align:center;">
        <div style="font-size:12px; color:#475569; text-transform:uppercase; letter-spacing:1px;">Código de Inscrição</div>
        <div style="font-size:24px; font-weight:700; color:#1d4ed8; margin-top:4px;">{{ $enrollment->formattedCode() }}</div>
    </div>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse; margin-bottom:20px;">
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b; width:40%;">Curso Seleccionado</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $enrollment->course->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Turno Preferencial</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $enrollment->shift }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">{{ $enrollment->documentTypeLabel() }}</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $enrollment->number_of_identify }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Valor da Propina</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ number_format($enrollment->netCourseFee(), 2, ',', '.') }} Kz</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Estado Actual</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $enrollment->status }}</td>
        </tr>
    </table>

    <p style="margin-bottom:0;">
        Assim que o pagamento for confirmado pela tesouraria, receberá um novo email com o seu recibo e,
        posteriormente, os detalhes oficiais da sua matrícula e turma.
    </p>
@endsection
