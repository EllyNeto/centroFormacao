{{-- Template de Email: Confirmação de Pagamento e Recibo (emails/payment-confirmed.blade.php) --}}
@extends('emails.layout')

@section('title', 'Pagamento Confirmado')
@section('header_subtitle', 'Confirmação de Pagamento e Emissão de Recibo')

@section('content')
    @php
        $enrollment = $payment->enrollment;
        $remainingBalance = $enrollment ? $enrollment->remainingBalance() : 0.0;
    @endphp

    <p style="margin-top:0;">Olá, <strong>{{ $enrollment->name ?? 'Formando' }}</strong>,</p>

    <p>
        Informamos que o seu pagamento foi <strong>confirmado com sucesso</strong> pela tesouraria do Centro de Formação.
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse; margin:20px 0;">
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b; width:42%;">Factura N.º</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $payment->invoice_number }}</td>
        </tr>
        @if ($payment->receipt_number)
            <tr>
                <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Recibo Oficial N.º</td>
                <td style="border-bottom:1px solid #e2e8f0; font-weight:700; color:#15803d;">{{ $payment->receipt_number }}</td>
            </tr>
        @endif
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Curso</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $enrollment->course->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Tipo de Pagamento</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $payment->payment_type ?: 'Propina do Curso' }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Montante Confirmado</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:700;">{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Método de Pagamento</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $payment->payment_method }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Saldo Pendente da Propina</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">
                {{ number_format($remainingBalance, 2, ',', '.') }} Kz
            </td>
        </tr>
    </table>

    <p style="margin-bottom:0;">
        Guarde esta confirmação para referência futura. Em caso de dúvida, contacte a nossa secretaria indicando o número do recibo.
    </p>
@endsection
