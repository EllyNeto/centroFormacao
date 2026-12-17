{{-- Layout Base de Emails Transaccionais do Centro de Formação (emails/layout.blade.php) --}}
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Centro de Formação')</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f6f9; font-family:Arial, Helvetica, sans-serif; color:#2f3b49;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f3f6f9; padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:8px; overflow:hidden; border:1px solid #e3e9ef;">
                    {{-- Cabeçalho --}}
                    <tr>
                        <td style="background-color:#1d4ed8; padding:24px 32px; text-align:left;">
                            <h1 style="margin:0; font-size:20px; color:#ffffff; font-weight:700;">
                                {{ config('app.name', 'Centro de Formação') }}
                            </h1>
                            <p style="margin:6px 0 0; font-size:13px; color:#dbeafe;">
                                @yield('header_subtitle', 'Notificação Oficial da Secretaria Académica')
                            </p>
                        </td>
                    </tr>

                    {{-- Corpo --}}
                    <tr>
                        <td style="padding:32px; font-size:14px; line-height:1.65; color:#2f3b49;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Rodapé --}}
                    <tr>
                        <td style="background-color:#f8fafc; padding:20px 32px; border-top:1px solid #e3e9ef; font-size:12px; color:#64748b; text-align:center;">
                            <p style="margin:0 0 6px;">
                                Esta mensagem foi enviada automaticamente pelo sistema do <strong>Centro de Formação</strong>.
                            </p>
                            <p style="margin:0;">
                                &copy; {{ date('Y') }} Centro de Formação — Luanda, Angola.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
