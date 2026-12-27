{{--
    Vista: Recibo Oficial de Pagamento Imprimível em A4 (admin/payment/receipt/index.blade.php)
    Descrição: Documento autónomo emitido após a confirmação do pagamento, com numeração própria
               (`RC-AAAA-NNNN`), referência à factura liquidada, valor por extenso em pt-AO,
               conta corrente do formando, suporte a "2.ª via" e carimbo "ANULADO".
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo {{ $payment->receipt_number }}</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra de acções não imprimível (voltar, ver factura e imprimir recibo) --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('payment.show', $payment->id) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar ao Pagamento
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('payment.invoice', $payment->id) }}" class="btn btn-secondary">
                <i class="fa fa-file-invoice-dollar"></i> Ver Factura
            </a>
            <button type="button" id="btnPrintDocument" class="btn btn-primary">
                <i class="fa fa-print"></i> Imprimir Recibo / PDF
            </button>
        </div>
    </div>

    {{-- Pré-cálculo dos valores da conta corrente da inscrição para exibição no recibo --}}
    @php
        $enrollment = $payment->enrollment;
        $courseFee = $enrollment ? $enrollment->effectiveCourseFee() : 0.0;
        $discount = $enrollment ? $enrollment->effectiveDiscountAmount() : 0.0;
        $netFee = $enrollment ? $enrollment->netCourseFee() : 0.0;
        $tuitionPaid = $enrollment ? $enrollment->confirmedTuitionPaymentsTotal() : 0.0;
        $extrasPaid = $enrollment ? $enrollment->confirmedExtraPaymentsTotal() : 0.0;
        $remainingBalance = $enrollment ? $enrollment->remainingBalance() : 0.0;
        $creditBalance = $enrollment ? $enrollment->creditBalance() : 0.0;
    @endphp

    <div class="sheet">
        {{-- Cabeçalho do Recibo --}}
        <div class="invoice-top-meta">
            <div class="invoice-org">
                <h2>Centro de Formação Profissional</h2>
                <p>Gestão Académica &amp; Tesouraria</p>
                <p>Moeda: Kwanza Angolano (AOA / Kz)</p>
                @if (! empty($isDuplicateCopy))
                    <p><strong>2.ª VIA</strong> (Reimpressão nº {{ $payment->receipt_print_count }})</p>
                @else
                    <p><strong>ORIGINAL</strong></p>
                @endif
            </div>
            <div class="invoice-badge-box">
                <div class="invoice-doc-type">
                    {{ $payment->isCanceled() ? 'RECIBO ANULADO' : 'RECIBO DE PAGAMENTO' }}
                </div>
                <div class="invoice-doc-number">Nº {{ $payment->receipt_number }}</div>
                <div class="doc-subtitle-meta">Factura: {{ $payment->invoice_number }} &bull; Ref: {{ $payment->reference }}</div>
                <span class="invoice-status-pill {{ $payment->isCanceled() ? 'status-canceled' : 'status-confirmed' }}">
                    {{ $payment->isCanceled() ? 'ANULADO' : 'CONFIRMADO' }}
                </span>
            </div>
        </div>

        @if ($payment->isCanceled())
            <div class="confirmation-note" style="border-color: #dc2626; background: #fef2f2; color: #991b1b;">
                <strong>DOCUMENTO ANULADO:</strong> {{ $payment->cancellation_reason ?: 'Pagamento anulado pela secretaria.' }}
                @if ($payment->annulled_at)
                    (Anulado em {{ $payment->annulled_at->format('d/m/Y \à\s H:i') }}{{ $payment->annulledBy ? ' por ' . $payment->annulledBy->name : '' }})
                @endif
            </div>
        @endif

        {{-- Dados do Recebimento --}}
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Recebemos de:</span>
                <span class="info-value"><strong>{{ $enrollment->name ?? 'N/A' }}</strong></span>
            </div>
            <div class="info-item">
                <span class="info-label">Data Confirmação:</span>
                <span class="info-value">{{ $payment->paid_at ? $payment->paid_at->format('d/m/Y H:i') : ($payment->payment_date ? $payment->payment_date->format('d/m/Y') : now()->format('d/m/Y')) }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">{{ $enrollment ? $enrollment->documentTypeLabel(true) : 'Documento' }}:</span>
                <span class="info-value">{{ $enrollment->number_of_identify ?? '-' }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Método Pgto:</span>
                <span class="info-value">{{ $payment->payment_method }}</span>
            </div>
            <div class="info-item">
                <span class="info-label">Inscrição / Curso:</span>
                <span class="info-value">{{ $enrollment ? $enrollment->formattedCode() : '-' }} &bull; {{ $enrollment->course->name ?? 'N/A' }}</span>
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

        {{-- Declaração de Recebimento e Valor por Extenso --}}
        <div class="confirmation-note">
            <p style="margin: 0 0 6px 0;">
                Declaramos ter recebido a quantia de
                <strong>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</strong>
                (<em>{{ ucfirst($payment->amountInWords()) }}</em>),
                referente a <strong>{{ $payment->itemLabel() }}</strong>,
                para liquidação da factura <strong>{{ $payment->invoice_number }}</strong>.
            </p>
        </div>

        {{-- Quadro da Conta Corrente do Formando --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th>Descrição do Movimento</th>
                        <th>Categoria</th>
                        <th class="text-right">Valor Recebido</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>{{ $payment->itemLabel() }}</strong></td>
                        <td>{{ $payment->payment_type ?: 'Propina do Curso' }}</td>
                        <td class="text-right"><strong>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="totals-box">
            <div class="totals-row">
                <span>Valor Contratado do Curso</span>
                <span>{{ number_format($courseFee, 2, ',', '.') }} Kz</span>
            </div>
            @if ($discount > 0)
                <div class="totals-row">
                    <span>Desconto Aplicado</span>
                    <span>- {{ number_format($discount, 2, ',', '.') }} Kz</span>
                </div>
                <div class="totals-row">
                    <span>Valor Líquido da Propina</span>
                    <span>{{ number_format($netFee, 2, ',', '.') }} Kz</span>
                </div>
            @endif
            <div class="totals-row">
                <span>Total Pago (Propina Confirmada)</span>
                <span>{{ number_format($tuitionPaid, 2, ',', '.') }} Kz</span>
            </div>
            @if ($extrasPaid > 0)
                <div class="totals-row">
                    <span>Taxas / Valores Adicionais Pagos</span>
                    <span>{{ number_format($extrasPaid, 2, ',', '.') }} Kz</span>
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
                <span>TOTAL RECEBIDO NESTE RECIBO</span>
                <span>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</span>
            </div>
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
                <small class="signature-name">{{ $enrollment->name ?? 'Assinatura' }}</small>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Tesouraria / Secretaria Geral</div>
                <small class="signature-name">{{ $payment->confirmedBy->name ?? 'Carimbo e Assinatura' }}</small>
            </div>
        </div>

        {{-- Rodapé institucional com aviso interno e data de emissão --}}
        <div class="doc-footer">
            <span>Documento interno de gestão. Não substitui documento fiscal certificado.</span>
            <span>{{ $payment->receipt_number }} &bull; Emitido em {{ now()->format('d/m/Y H:i') }}</span>
        </div>
    </div>
</body>
</html>
