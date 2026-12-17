{{-- Template de Email: Confirmação de Matrícula (emails/registration-confirmed.blade.php) --}}
@extends('emails.layout')

@section('title', 'Matrícula Confirmada')
@section('header_subtitle', 'Confirmação Oficial de Matrícula e Turma')

@section('content')
    @php
        $enrollment = $registration->enrollment;
        $room = $registration->room;
    @endphp

    <p style="margin-top:0;">Olá, <strong>{{ $enrollment->name ?? 'Formando' }}</strong>,</p>

    <p>
        Parabéns! A sua matrícula no <strong>Centro de Formação</strong> foi oficialmente <strong>confirmada e activada</strong>.
        Abaixo encontra os dados do seu processo académico e da turma atribuída:
    </p>

    <div style="margin:22px 0; padding:16px 20px; background-color:#f0fdf4; border:1px dashed #15803d; border-radius:6px; text-align:center;">
        <div style="font-size:12px; color:#475569; text-transform:uppercase; letter-spacing:1px;">Número Oficial de Estudante</div>
        <div style="font-size:24px; font-weight:700; color:#15803d; margin-top:4px;">{{ $registration->displayStudentNumber() }}</div>
    </div>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse; margin-bottom:20px;">
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b; width:40%;">Código da Matrícula</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $registration->formattedCode() }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Curso</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $enrollment->course->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Turma</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $room->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Turno e Horário</td>
            <td style="border-bottom:1px solid #e2e8f0;">
                {{ $room->shift ?? 'N/A' }}
                @if ($room && $room->start_time && $room->end_time)
                    ({{ substr((string) $room->start_time, 0, 5) }} - {{ substr((string) $room->end_time, 0, 5) }})
                @endif
            </td>
        </tr>
        @if ($room && is_array($room->days_of_week) && count($room->days_of_week) > 0)
            <tr>
                <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Dias de Aula</td>
                <td style="border-bottom:1px solid #e2e8f0;">{{ implode(', ', $room->days_of_week) }}</td>
            </tr>
        @endif
        @if ($room?->classroom)
            <tr>
                <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Sala de Aula</td>
                <td style="border-bottom:1px solid #e2e8f0;">Sala {{ $room->classroom->number_of_classroom }}</td>
            </tr>
        @endif
        @if ($room?->teacher)
            <tr>
                <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Formador</td>
                <td style="border-bottom:1px solid #e2e8f0;">{{ $room->teacher->name }}</td>
            </tr>
        @endif
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Ano Lectivo</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $registration->academic_year }}</td>
        </tr>
    </table>

    <p style="margin-bottom:0;">
        Desejamos-lhe uma excelente formação! Em caso de dúvidas sobre o início das aulas, contacte a secretaria.
    </p>
@endsection
