<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de Pagamento e Facturação (`Payment`).
 *
 * Representa cada movimento financeiro registado para uma inscrição/matrícula.
 * Cada pagamento gera automaticamente um número de factura (`FT-AAAA-NNNN`) e uma referência única.
 * O seu estado (`Pendente`, `Confirmado`, `Anulado`) controla directamente o tipo de documento
 * emitido e a confirmação automática da matrícula do formando.
 */
class Payment extends Model
{
    use SoftDeletes;

    /** Pagamento registado mas ainda por validar (gera Factura Pró-Forma). */
    public const STATUS_PENDING = 'Pendente';

    /** Pagamento validado/liquidado (gera Factura-Recibo e habilita confirmação da matrícula). */
    public const STATUS_CONFIRMED = 'Confirmado';

    /**
     * Reservado para expiração automática via futura integração com gateway/API bancária.
     * Não é exposto como opção de anulação manual na interface.
     */
    public const STATUS_CANCELED = 'Anulado';

    /**
     * Lista oficial de estados seleccionáveis pelo utilizador (Pendente ou Confirmado).
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
    ];

    /**
     * Métodos de pagamento aceites pela secretaria do centro de formação.
     *
     * @var list<string>
     */
    public const METHODS = [
        'Dinheiro',
        'Transferência Bancária',
        'Multicaixa Express',
        'TPA / Cartão',
        'Depósito Bancário',
    ];

    protected $table = 'payments';

    protected $fillable = [
        'invoice_number',
        'reference',
        'enrollment_id',
        'registration_id',
        'amount',
        'payment_method',
        'payment_date',
        'paid_at',
        'status',
        'notes',
        'cancellation_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'paid_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Inscrição / candidato titular deste pagamento.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * Matrícula vinculada a este pagamento (quando já existir no sistema).
     */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /**
     * Filtra apenas pagamentos confirmados (usado no cálculo de receita real e saldo pago).
     */
    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    /**
     * Filtra apenas pagamentos pendentes de validação.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Filtra apenas pagamentos anulados.
     */
    public function scopeCanceled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELED);
    }

    /**
     * Devolve o código interno legível do pagamento (ex: PAG-0001).
     */
    public function formattedCode(): string
    {
        return 'PAG-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Determina o título fiscal apresentado na factura impressa conforme o estado:
     * - Confirmado => Factura-Recibo
     * - Pendente   => Factura Pró-Forma
     * - Anulado    => Factura Anulada
     */
    public function invoiceTitle(): string
    {
        return match ($this->status) {
            self::STATUS_CONFIRMED => 'Factura-Recibo',
            self::STATUS_CANCELED => 'Factura Anulada',
            default => 'Factura Pró-Forma',
        };
    }

    /**
     * Devolve a classe CSS do badge visual correspondente ao estado do pagamento.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_CONFIRMED => 'badge-success',
            self::STATUS_CANCELED => 'badge-danger',
            default => 'badge-warning',
        };
    }

    /**
     * Indica se o pagamento já está confirmado.
     */
    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    /**
     * Indica se o pagamento aguarda validação.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Indica se o pagamento foi anulado.
     */
    public function isCanceled(): bool
    {
        return $this->status === self::STATUS_CANCELED;
    }

    /**
     * Gera o próximo número sequencial único de factura para o ano indicado (ex: FT-2026-0001).
     *
     * Considera registos eliminados via SoftDeletes (`withTrashed`) para evitar colisão
     * na restrição `UNIQUE` da base de dados e preservar a numeração sequencial fiscal.
     */
    public static function generateInvoiceNumber(?int $year = null): string
    {
        $targetYear = $year ?? (int) now()->format('Y');
        $prefix = 'FT-'.$targetYear.'-';

        // Obtém a última factura emitida no ano alvo com bloqueio pessimista para evitar condição de corrida.
        $latestInvoice = static::withTrashed()
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->lockForUpdate()
            ->value('invoice_number');

        $nextSequence = 1;
        if (is_string($latestInvoice)) {
            $suffix = substr($latestInvoice, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        // Garante unicidade mesmo sob inserções concorrentes dentro da transacção.
        do {
            $candidate = $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (static::withTrashed()->where('invoice_number', $candidate)->lockForUpdate()->exists());

        return $candidate;
    }

    /**
     * Gera uma referência de pagamento única no formato `REC-AAAAMMDD-XXXX`.
     */
    public static function generateReference(): string
    {
        $datePrefix = 'REC-'.now()->format('Ymd').'-';

        do {
            $candidate = $datePrefix.random_int(1000, 9999);
        } while (static::withTrashed()->where('reference', $candidate)->lockForUpdate()->exists());

        return $candidate;
    }
}
