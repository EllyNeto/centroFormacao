{{--
    Vista: Factura Oficial Imprimível em A4 (admin/payment/invoice/index.blade.php)
    Descrição: Documento autónomo formatado para impressão e exportação em PDF via navegador
               (regras `@media print` em public/css/print-students.css + window.print() em
               public/js/print-students.js). Adapta automaticamente o título e o carimbo:
               - Confirmado => Factura-Recibo
               - Pendente   => Factura Pró-Forma
               - Anulado    => Factura Anulada
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $payment->invoiceTitle() }} {{ $payment->invoice_number }}</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra de acções não imprimível (voltar, abrir recibo e imprimir A4) --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('payment.show', $payment->id) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar ao Pagamento
        </a>
        <div class="action-buttons-group">
            @if ($payment->hasReceipt())
                <a href="{{ route('payment.receipt', $payment->id) }}" class="btn btn-secondary">
                    <i class="fa fa-receipt"></i> Abrir Recibo ({{ $payment->receipt_number }})
                </a>
            @endif
            <button type="button" id="btnPrintDocument" class="btn btn-primary">
                <i class="fa fa-print"></i> Imprimir / Guardar PDF
            </button>
        </div>
    </div>

    <div class="sheet">
        {{-- Cabeçalho Fiscal --}}
        <div class="invoice-top-meta">
            <div class="invoice-org">
                <h2>Centro de Formação Profissional</h2>
                <p>Gestão Académica &amp; Secretaria Financeira</p>
                <p>Moeda: Kwanza Angolano (AOA / Kz)</p>
                <p>Documento processado por computador</p>
            </div>
            <div class="invoice-badge-box">
                <div class="invoice-doc-type">{{ $payment->invoiceTitle() }}</div>
                <div class="invoice-doc-number">Nº {{ $payment->invoice_number }}</div>
                <div class="doc-subtitle-meta">Ref: {{ $payment->reference }}</div>
                @php
                    $statusClass = match ($payment->status) {
                        'Confirmado' => 'status-confirmed',
                        'Cancelado' => 'status-canceled',
                        default => 'status-pending',
                    };
                @endphp
                <span class="invoice-status-pill {{ $statusClass }}">{{ $payment->status }}</span>
            </div>
        </div>

        {{-- Dados do Cliente e do Documento --}}
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Formando:</span>
                <span class="info-value"><strong>{{ $payment->enrollment->name ?? 'N/A' }}</strong></span>
            </div>
            <div class="info-item">
                <span class="info-label">Data Emissão:</span>
                <span class="info-value">{{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : now()->format('d/m/Y') }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">{{ $payment->enrollment ? $payment->enrollment->documentTypeLabel(true) : 'Documento' }}:</span>
                <span class="info-value">{{ $payment->enrollment->number_of_identify ?? '-' }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Método Pgto:</span>
                <span class="info-value">{{ $payment->payment_method }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Contacto:</span>
                <span class="info-value">{{ $payment->enrollment->phone ?? '-' }} &bull; {{ $payment->enrollment->email ?? '-' }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Confirmação:</span>
                <span class="info-value">{{ $payment->paid_at ? $payment->paid_at->format('d/m/Y H:i') : 'Aguardando confirmação' }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Inscrição:</span>
                <span class="info-value">{{ $payment->enrollment ? $payment->enrollment->formattedCode() : '-' }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Matrícula / Turma:</span>
                <span class="info-value">
                    @if ($payment->registration)
                        {{ $payment->registration->student_number ? $payment->registration->student_number . ' • ' : '' }}{{ $payment->registration->formattedCode() }} ({{ $payment->registration->room->name ?? 'N/A' }})
                    @else
                        Por atribuir
                    @endif
                </span>
            </div>
        </div>

        {{-- Tabela de Itens Facturados --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="col-num text-center">#</th>
                        <th>Descrição do Serviço Formativo</th>
                        <th>Turno / Ano</th>
                        <th class="text-right">Preço Curso</th>
                        <th class="text-right">Valor Facturado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center">1</td>
                        <td>
                            <strong>{{ $payment->itemLabel() }}</strong>
                            <div class="doc-item-subtext">
                                Categoria: {{ $payment->payment_type ?: 'Propina do Curso' }}
                                @if ($payment->enrollment?->course?->duration)
                                    &bull; Carga horária: {{ $payment->enrollment->course->formattedDuration() }}
                                @endif
                            </div>
                        </td>
                        <td>
                            {{ $payment->enrollment->shift ?? '-' }}
                            @if ($payment->registration)
                                / {{ $payment->registration->academic_year }}
                            @endif
                        </td>
                        <td class="text-right">{{ number_format($payment->enrollment ? $payment->enrollment->netCourseFee() : 0, 2, ',', '.') }} Kz</td>
                        <td class="text-right"><strong>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Quadro de Totais e Conta Corrente --}}
        @php
            $courseTotal = $payment->enrollment ? $payment->enrollment->effectiveCourseFee() : 0.0;
            $discountAmount = $payment->enrollment ? $payment->enrollment->effectiveDiscountAmount() : 0.0;
            $tuitionConfirmedTotal = $payment->enrollment ? $payment->enrollment->confirmedTuitionPaymentsTotal() : 0.0;
            $extrasConfirmedTotal = $payment->enrollment ? $payment->enrollment->confirmedExtraPaymentsTotal() : 0.0;
            $remainingBalance = $payment->enrollment ? $payment->enrollment->remainingBalance() : 0.0;
            $creditBalance = $payment->enrollment ? $payment->enrollment->creditBalance() : 0.0;
        @endphp
        <div class="totals-box">
            <div class="totals-row">
                <span>Valor Contratado do Curso</span>
                <span>{{ number_format($courseTotal, 2, ',', '.') }} Kz</span>
            </div>
            @if ($discountAmount > 0)
                <div class="totals-row">
                    <span>Desconto Aplicado</span>
                    <span>- {{ number_format($discountAmount, 2, ',', '.') }} Kz</span>
                </div>
            @endif
            <div class="totals-row">
                <span>Propina Paga Acumulada</span>
                <span>{{ number_format($tuitionConfirmedTotal, 2, ',', '.') }} Kz</span>
            </div>
            @if ($extrasConfirmedTotal > 0)
                <div class="totals-row">
                    <span>Taxas / Valores Adicionais Pagos</span>
                    <span>{{ number_format($extrasConfirmedTotal, 2, ',', '.') }} Kz</span>
                </div>
            @endif
            <div class="totals-row">
                <span>Saldo em Dívida (Propina)</span>
                <span>{{ number_format($remainingBalance, 2, ',', '.') }} Kz</span>
            </div>
            @if ($creditBalance > 0)
                <div class="totals-row">
                    <span>Saldo a Favor / Crédito (Informativo)</span>
                    <span>{{ number_format($creditBalance, 2, ',', '.') }} Kz</span>
                </div>
            @endif
            <div class="totals-row">
                <span>TOTAL DESTA FACTURA</span>
                <span>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</span>
            </div>
        </div>

        {{-- Nota de Confirmação da Matrícula --}}
        <div class="confirmation-note">
            @if ($payment->isConfirmed())
                <strong>Situação da Matrícula:</strong>
                @if ($payment->registration)
                    Matrícula <strong>{{ $payment->registration->formattedCode() }}</strong> encontra-se no estado <strong>{{ $payment->registration->status }}</strong>
                    @if ($payment->registration->confirmed_at)
                        (confirmada em {{ $payment->registration->confirmed_at->format('d/m/Y \à\s H:i') }})
                    @endif
                    para a turma <strong>{{ $payment->registration->room->name ?? 'N/A' }}</strong>.
                @else
                    Pagamento confirmado. O formando está apto para confirmação imediata da matrícula numa turma aberta.
                @endif
            @elseif ($payment->isPending())
                <strong>Atenção:</strong> Esta é uma <strong>Factura Pró-Forma</strong> com pagamento <strong>Pendente</strong>. A confirmação definitiva da matrícula depende da validação/confirmação deste pagamento.
            @else
                <strong>Documento Anulado:</strong> {{ $payment->cancellation_reason ?: 'Pagamento anulado pela secretaria.' }}
            @endif
        </div>

        @if ($payment->notes)
            <p class="doc-notes-paragraph">
                <strong>Observações:</strong> {{ $payment->notes }}
            </p>
        @endif

        {{-- Assinaturas --}}
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">O Formando / Responsável</div>
                <small class="signature-name">{{ $payment->enrollment->name ?? 'Assinatura' }}</small>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Tesouraria / Secretaria Geral</div>
                <small class="signature-name">Carimbo e Assinatura</small>
            </div>
        </div>

        {{-- Rodapé institucional com aviso interno e data de emissão --}}
        <div class="doc-footer">
            <span>Documento interno de gestão. Não substitui documento fiscal certificado.</span>
            <span>{{ $payment->invoice_number }} &bull; Emitido em {{ now()->format('d/m/Y H:i') }}</span>
        </div>
    </div>
</body>
</html>
