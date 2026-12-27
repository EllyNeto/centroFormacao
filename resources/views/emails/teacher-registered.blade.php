{{-- Template de Email: Confirmação de Cadastro de Formador (emails/teacher-registered.blade.php) --}}
@extends('emails.layout')

@section('title', 'Cadastro de Formador Confirmado')
@section('header_subtitle', 'Bem-vindo ao Corpo Docente do Centro de Formação')

@section('content')
    <p style="margin-top:0;">Olá, <strong>{{ $teacher->name }}</strong>,</p>

    <p>
        O seu cadastro como formador no <strong>Centro de Formação</strong> foi efectuado com sucesso.
        Abaixo encontra o resumo dos dados registados no sistema:
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse; margin:20px 0;">
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b; width:40%;">Nome Completo</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ $teacher->name }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">{{ $teacher->documentTypeLabel() }}</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $teacher->number_of_identify }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Email</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $teacher->email }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Telefone</td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $teacher->phone }}</td>
        </tr>
        <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;">Especialização(ões)</td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:600;">{{ implode(', ', $teacher->specializations()) }}</td>
        </tr>
    </table>

    <p style="margin-bottom:0;">
        Caso seja necessário actualizar algum dos seus dados, contacte a secretaria ou a coordenação pedagógica.
    </p>
@endsection
