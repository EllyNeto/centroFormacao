{{--
    Vista: Relatório de Pagamentos - Versão Imprimível A4 (admin/payment/report/print.blade.php)
    Descrição: Documento oficial pronto para impressão ou Guardar em PDF pelo navegador,
               preservando os filtros aplicados na listagem de pagamentos (tipo, estado, método e pesquisa).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Pagamentos</title>
    <link rel="stylesheet" href="{{ asset('icons/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print-students.css') }}?v={{ filemtime(public_path('css/print-students.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/print-documents.css') }}?v={{ filemtime(public_path('css/print-documents.css')) }}">
    <script src="{{ asset('js/print-students.js') }}?v={{ filemtime(public_path('js/print-students.js')) }}" defer></script>
</head>
<body>
    {{-- Barra superior de acções (voltar, exportar CSV e imprimir PDF) oculta na impressão --}}
    <div class="no-print-bar no-print">
        <a href="{{ route('payment.index', request()->query()) }}" class="btn btn-secondary">
            <i class="fa fa-arrow-left"></i> Voltar aos Pagamentos
        </a>
        <div class="action-buttons-group">
            <a href="{{ route('payment.report.export', request()->query()) }}" class="btn btn-secondary">
                <i class="fa fa-file-csv"></i> Exportar CSV
            </a>
            <button type="button" id="btnPrintDocument" class="btn btn-primary">
                <i class="fa fa-print"></i> Imprimir / PDF
            </button>
        </div>
    </div>

    {{-- Folha A4 formatada do relatório para impressão --}}
    <div class="sheet">
        {{-- Cabeçalho institucional e resumo dos filtros aplicados --}}
        <div class="doc-header">
            <h2>Centro de Formação Profissional</h2>
            <h1>Relatório Geral de Pagamentos</h1>
            <p>
                Tipo: {{ $filters['payment_type'] ?: 'Todos' }} &bull;
                Estado: {{ $filters['status'] ?: 'Todos' }} &bull;
                Método: {{ $filters['payment_method'] ?: 'Todos' }}
                @if ($filters['search'] !== '')
                    &bull; Pesquisa: &ldquo;{{ $filters['search'] }}&rdquo;
                @endif
            </p>
        </div>

        {{-- Faixa de indicadores financeiros globais (KPIs) --}}
        <div class="kpi-strip">
            <div class="kpi-box">
                <small>Total de Registos</small>
                <strong>{{ $totals['count'] }}</strong>
            </div>
            <div class="kpi-box">
                <small>Receita Confirmada ({{ $totals['confirmed_count'] }})</small>
                <strong>{{ number_format($totals['confirmed_amount'], 2, ',', '.') }} Kz</strong>
            </div>
            <div class="kpi-box">
                <small>Pendentes ({{ $totals['pending_count'] }})</small>
                <strong>{{ number_format($totals['pending_amount'], 2, ',', '.') }} Kz</strong>
            </div>
            <div class="kpi-box">
                <small>Anulados</small>
                <strong>{{ $totals['canceled_count'] }}</strong>
            </div>
        </div>

        {{-- Tabela detalhada de pagamentos --}}
        <div class="doc-table-wrap">
            <table class="students-table">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Factura / Recibo</th>
                        <th>Candidato / Curso</th>
                        <th>Tipo</th>
                        <th>Método</th>
                        <th class="text-center">Data</th>
                        <th class="text-right">Montante</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $index => $payment)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $payment->invoice_number }}</strong>
                                @if ($payment->hasReceipt())
                                    <br><small>{{ $payment->receipt_number }}</small>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $payment->enrollment->name ?? 'N/A' }}</strong>
                                <br><small>{{ $payment->enrollment->course->name ?? 'N/A' }}</small>
                            </td>
                            <td>{{ $payment->payment_type ?: 'Propina do Curso' }}</td>
                            <td>{{ $payment->payment_method }}</td>
                            <td class="text-center">{{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}</td>
                            <td class="text-right"><strong>{{ number_format((float) $payment->amount, 2, ',', '.') }} Kz</strong></td>
                            <td class="text-center">{{ $payment->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">Nenhum pagamento encontrado para os filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Resumo por Método de Pagamento --}}
        @if ($methodStats->isNotEmpty())
            <h3 class="doc-section-heading">Distribuição por Método de Pagamento</h3>
            <div class="doc-table-wrap">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Método de Pagamento</th>
                            <th class="text-center">Total de Registos</th>
                            <th class="text-center">Confirmados</th>
                            <th class="text-right">Receita Confirmada</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($methodStats as $methodRow)
                            <tr>
                                <td><strong>{{ $methodRow['method'] }}</strong></td>
                                <td class="text-center">{{ $methodRow['total_count'] }}</td>
                                <td class="text-center">{{ $methodRow['confirmed_count'] }}</td>
                                <td class="text-right"><strong>{{ number_format($methodRow['confirmed_amount'], 2, ',', '.') }} Kz</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Resumo por Tipo de Pagamento --}}
        @if ($typeStats->isNotEmpty())
            <h3 class="doc-section-heading">Distribuição por Tipo de Pagamento</h3>
            <div class="doc-table-wrap">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Tipo de Pagamento</th>
                            <th class="text-center">Total de Registos</th>
                            <th class="text-center">Confirmados</th>
                            <th class="text-right">Receita Confirmada</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($typeStats as $typeRow)
                            <tr>
                                <td><strong>{{ $typeRow['type'] }}</strong></td>
                                <td class="text-center">{{ $typeRow['total_count'] }}</td>
                                <td class="text-center">{{ $typeRow['confirmed_count'] }}</td>
                                <td class="text-right"><strong>{{ number_format($typeRow['confirmed_amount'], 2, ',', '.') }} Kz</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        {{-- Bloco de assinaturas e carimbo oficial --}}
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Tesouraria / Secretaria</div>
                <small class="signature-name">Responsável de Emissão</small>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Direcção Geral</div>
                <small class="signature-name">Visto e Aprovação</small>
            </div>
        </div>

        {{-- Rodapé do documento impresso com aviso interno e data/hora de emissão --}}
        <div class="doc-footer">
            <span>Emitido em: {{ now()->format('d/m/Y \à\s H:i') }}</span>
            <span>Documento interno de gestão. Não substitui documento fiscal certificado.</span>
        </div>
    </div>
</body>
</html>
