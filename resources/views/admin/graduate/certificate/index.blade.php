{{--
    Vista: Certificado Oficial Imprimível em A4 Paisagem (admin/graduate/certificate/index.blade.php)
    Descrição: Certificado de conclusão de formação profissional emitido pelo Centro de Formação,
               com QR Code SVG de comprovação de autenticidade e aba dedicada à assinatura digital do Director.
--}}
@php
    $monthNames = [
        1 => 'Janeiro',
        2 => 'Fevereiro',
        3 => 'Março',
        4 => 'Abril',
        5 => 'Maio',
        6 => 'Junho',
        7 => 'Julho',
        8 => 'Agosto',
        9 => 'Setembro',
        10 => 'Outubro',
        11 => 'Novembro',
        12 => 'Dezembro',
    ];
    $issueMonth = $monthNames[(int) $completionDate->format('n')] ?? $completionDate->format('m');
    $formattedLongDate = $completionDate->format('d').' de '.$issueMonth.' de '.$completionDate->format('Y');
    $enrollment = $graduate->enrollment;
    $room = $graduate->room;
    $periodText = ($room?->start_date && $room?->end_date)
        ? 'de '.$room->start_date->format('d/m/Y').' a '.$room->end_date->format('d/m/Y')
        : 'no ano lectivo de '.$graduate->academic_year;
@endphp
<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificado {{ $certificateCode }} — {{ $enrollment->name ?? 'Finalista' }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-certificate.css') }}?v={{ filemtime(public_path('css/print-certificate.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra de Acções não Imprimível --}}
    <div class="no-print-bar no-print">
        <a href="{{ $backUrl }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left" aria-hidden="true"></i> {{ $backLabel }}
        </a>
        <div class="action-buttons-group">
            <a href="{{ $verificationUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-verify">
                <i class="fa fa-shield-alt" aria-hidden="true"></i> Comprovar Autenticidade
            </a>
            <button type="button" id="btnPrintDocument" class="btn btn-primary">
                <i class="fa fa-print" aria-hidden="true"></i> Imprimir Certificado / PDF
            </button>
        </div>
    </div>

    {{-- Folha Oficial do Certificado --}}
    <div class="certificate-sheet">
        <div class="certificate-frame-outer">
            <div class="certificate-frame-inner">
                <span class="corner-ornament corner-tl" aria-hidden="true"></span>
                <span class="corner-ornament corner-tr" aria-hidden="true"></span>
                <span class="corner-ornament corner-bl" aria-hidden="true"></span>
                <span class="corner-ornament corner-br" aria-hidden="true"></span>

                {{-- Cabeçalho Institucional --}}
                <header class="cert-header">
                    <div class="cert-brand">
                        <div class="cert-emblem" aria-hidden="true">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                            </svg>
                        </div>
                        <div>
                            <div class="cert-org-name">{{ $institutionName }}</div>
                            <div class="cert-org-sub">{{ $brandName }} &bull; Direcção Pedagógica e Formação Profissional</div>
                        </div>
                    </div>

                    <div class="cert-code-box">
                        <div class="cert-code-label">Certificado Nº</div>
                        <div class="cert-code-value">{{ $certificateCode }}</div>
                        <div class="cert-student-number">
                            Estudante: <strong>{{ $graduate->student_number ?: $graduate->formattedCode() }}</strong>
                        </div>
                    </div>
                </header>

                {{-- Corpo do Certificado --}}
                <main class="cert-body">
                    <div class="cert-kicker">República de Angola &bull; Formação Profissional</div>
                    <h1 class="cert-title">Certificado</h1>
                    <div class="cert-title-divider" aria-hidden="true"></div>

                    <p class="cert-lead">Certifica-se, para os devidos efeitos legais, que</p>
                    <div class="cert-graduate-name">{{ $enrollment->name ?? 'Finalista' }}</div>

                    <p class="cert-statement">
                        portador(a) do documento
                        <strong>{{ $enrollment ? $enrollment->formattedDocument() : '—' }}</strong>,
                        concluiu com aproveitamento o curso de formação profissional de
                        <span class="cert-course-highlight">{{ $course->name ?? 'Curso Profissional' }}</span>,
                        com a carga horária de
                        <strong>{{ $course ? $course->formattedDuration(true) : '—' }}</strong>,
                        realizado {{ $periodText }} na turma
                        <strong>{{ $room->name ?? '—' }}</strong>,
                        estando habilitado(a) com os conhecimentos técnicos e práticos ministrados por esta instituição.
                    </p>

                    <div class="cert-meta-strip">
                        <span><strong>Curso:</strong> {{ $course->name ?? '—' }}</span>
                        <span><strong>Carga Horária:</strong> {{ $course ? $course->formattedDuration(true) : '—' }}</span>
                        <span><strong>Turma:</strong> {{ $room->name ?? '—' }}</span>
                        <span><strong>Ano Lectivo:</strong> {{ $graduate->academic_year }}</span>
                    </div>

                    <p class="cert-issue-date">
                        {{ $institutionCity }}, {{ $formattedLongDate }}.
                    </p>
                </main>

                {{-- Rodapé: QR Code de Comprovação + Selo Oficial + Aba de Assinatura Digital do Director --}}
                <section class="cert-bottom-grid" aria-label="Autenticação e assinatura digital">
                    {{-- 1. Bloco de Comprovação por QR Code --}}
                    <div class="cert-qr-panel">
                        <div class="cert-qr-code-box" data-certificate-qr>
                            {!! $qrCodeSvg !!}
                        </div>
                        <div class="cert-qr-details">
                            <span class="cert-qr-badge">Verificação Oficial</span>
                            <p class="cert-qr-text">
                                Leia este código QR para comprovar que este certificado foi emitido pelo
                                <strong>{{ $institutionName }}</strong>.
                            </p>
                            <div class="cert-qr-hash">Código: {{ $formattedHash }}</div>
                        </div>
                    </div>

                    {{-- 2. Selo Institucional --}}
                    <div class="cert-seal-panel" aria-hidden="true">
                        <svg class="cert-seal-svg" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="60" cy="60" r="54" fill="#fffdf7" stroke="#b48a3e" stroke-width="2.5" />
                            <circle cx="60" cy="60" r="46" fill="none" stroke="#18181b" stroke-width="1.2" stroke-dasharray="3 3" />
                            <path d="M60 28l18 9-18 9-18-9 18-9z" fill="#18181b" />
                            <path d="M48 41v9c5 4 19 4 24 0v-9" fill="none" stroke="#18181b" stroke-width="2.2" stroke-linecap="round" />
                            <text x="60" y="72" text-anchor="middle" font-family="sans-serif" font-size="8.5" font-weight="800" fill="#18181b" letter-spacing="1.2">AUTÊNTICO</text>
                            <text x="60" y="84" text-anchor="middle" font-family="sans-serif" font-size="6.5" font-weight="700" fill="#9a7029" letter-spacing="0.8">CENTRO DE FORMAÇÃO</text>
                            <text x="60" y="94" text-anchor="middle" font-family="monospace" font-size="6.5" font-weight="700" fill="#475569">{{ $graduate->academic_year }}</text>
                        </svg>
                    </div>

                    {{-- 3. Aba Dedicada da Assinatura Digital do Director --}}
                    <div class="director-signature-tab-wrapper" data-director-signature-tab>
                        <div class="director-signature-tab-label">
                            <i class="fa fa-signature" aria-hidden="true"></i>
                            <span>Assinatura Digital do Director</span>
                        </div>
                        <div class="director-signature-tab-body">
                            <div class="director-signature-graphic">
                                @if ($directorSignatureUrl)
                                    <img
                                        src="{{ $directorSignatureUrl }}"
                                        alt="Assinatura digital de {{ $directorName }}"
                                        class="director-signature-img"
                                    >
                                @else
                                    {{-- Assinatura digital caligráfica vectorial institucional --}}
                                    <svg class="director-signature-svg" viewBox="0 0 240 60" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Assinatura digital do Director {{ $directorName }}">
                                        <path d="M18 42 C 26 14, 42 10, 44 34 C 46 44, 54 14, 68 18 C 76 20, 72 40, 82 36 C 92 32, 98 20, 108 24 C 114 26, 112 38, 124 34 C 136 30, 142 16, 154 22 C 162 26, 160 36, 174 32 C 186 28, 198 20, 214 26" stroke="#18181b" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M28 48 C 76 43, 148 41, 220 46" stroke="#b48a3e" stroke-width="1.3" stroke-linecap="round" opacity="0.85" />
                                    </svg>
                                @endif
                            </div>
                            <div class="director-signature-line"></div>
                            <div class="director-name">{{ $directorName }}</div>
                            <div class="director-title">{{ $directorTitle }}</div>
                            <div class="director-digital-stamp">
                                <span class="director-digital-pill">&#10003; Assinado Digitalmente</span>
                                <span class="director-digital-code">{{ $formattedHash }}</span>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Rodapé de Rastreabilidade --}}
                <footer class="cert-footnote">
                    <span>Documento oficial emitido electronicamente por {{ $institutionName }}.</span>
                    <span>Verificação online: {{ $verificationUrl }}</span>
                </footer>
            </div>
        </div>
    </div>
</body>
</html>
