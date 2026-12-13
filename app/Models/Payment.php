<?php

namespace App\Models;

use App\Support\AmountInWords;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de Pagamento, Facturação e Recibos (`Payment`).
 *
 * Representa cada movimento financeiro registado para uma inscrição/matrícula:
 * - Emite número sequencial único de factura (`FT-AAAA-NNNN`);
 * - Na confirmação, emite número sequencial único de recibo (`RC-AAAA-NNNN`) e grava `confirmed_by`;
 * - Suporta Propina do Curso e valores adicionais (Taxa de Inscrição, Certificado, Material, Outro);
 * - Pagamentos confirmados são imutáveis; só podem ser anulados com motivo obrigatório (`annulled_by`).
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, SoftDeletes;

    /** Pagamento registado mas ainda por validar (gera Factura Pró-Forma). */
    public const STATUS_PENDING = 'Pendente';

    /** Pagamento validado/liquidado (habilita emissão de Recibo e confirmação de matrícula para propina). */
    public const STATUS_CONFIRMED = 'Confirmado';

    /** Pagamento anulado com motivo obrigatório (preserva numeração fiscal e histórico). */
    public const STATUS_CANCELED = 'Anulado';

    /** Categorias oficiais de lançamento financeiro. */
    public const TYPE_TUITION = 'Propina do Curso';

    public const TYPE_ENROLLMENT_FEE = 'Taxa de Inscrição';

    public const TYPE_CERTIFICATE = 'Certificado';

    public const TYPE_MATERIAL = 'Material Didáctico';

    public const TYPE_OTHER = 'Outro / Valor Adicional';

    /**
     * Lista de categorias seleccionáveis pelo utilizador.
     *
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_TUITION,
        self::TYPE_ENROLLMENT_FEE,
        self::TYPE_CERTIFICATE,
        self::TYPE_MATERIAL,
        self::TYPE_OTHER,
    ];

    /**
     * Lista oficial de estados seleccionáveis na criação/edição de pagamento pendente.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
    ];

    /**
     * Todos os estados para filtros na listagem.
     *
     * @var list<string>
     */
    public const ALL_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELED,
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

    /** Aviso institucional obrigatório até certificação fiscal AGT. */
    public const INTERNAL_DOCUMENT_DISCLAIMER = 'Documento interno de gestão. Não substitui documento fiscal certificado.';

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'payments';

    /** Valores por omissão aplicados a novos registos em memória. */
    protected $attributes = [
        'payment_type' => self::TYPE_TUITION,
        'receipt_print_count' => 0,
    ];

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'invoice_number',
        'receipt_number',
        'reference',
        'enrollment_id',
        'registration_id',
        'payment_type',
        'description',
        'amount',
        'payment_method',
        'payment_date',
        'paid_at',
        'confirmed_by',
        'status',
        'notes',
        'cancellation_reason',
        'annulled_by',
        'annulled_at',
        'receipt_print_count',
    ];

    /** Conversões automáticas de tipos para montantes, contadores e datas. */
    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'paid_at' => 'datetime',
        'annulled_at' => 'datetime',
        'receipt_print_count' => 'integer',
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
     * Utilizador que confirmou o pagamento.
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Utilizador que anulou o pagamento.
     */
    public function annulledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'annulled_by');
    }

    /**
     * Filtra apenas pagamentos confirmados.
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
     * Filtra apenas pagamentos de propina do curso.
     */
    public function scopeTuition(Builder $query): Builder
    {
        return $query->where('payment_type', self::TYPE_TUITION);
    }

    /**
     * Devolve o código interno legível do pagamento (ex: PAG-0001).
     */
    public function formattedCode(): string
    {
        return 'PAG-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Determina o título apresentado na factura impressa conforme o estado:
     * - Confirmado => Factura
     * - Pendente   => Factura Pró-Forma
     * - Anulado    => Factura Anulada
     */
    public function invoiceTitle(): string
    {
        return match ($this->status) {
            self::STATUS_CONFIRMED => 'Factura',
            self::STATUS_CANCELED => 'Factura Anulada',
            default => 'Factura Pró-Forma',
        };
    }

    /**
     * Indica se o pagamento corresponde à propina principal do curso.
     */
    public function isTuition(): bool
    {
        return ($this->payment_type ?: self::TYPE_TUITION) === self::TYPE_TUITION;
    }

    /**
     * Indica se o pagamento já possui recibo emitido (confirmado ou anulado após confirmação).
     */
    public function hasReceipt(): bool
    {
        return is_string($this->receipt_number) && $this->receipt_number !== '';
    }

    /**
     * Descrição completa do item facturado/recebido.
     */
    public function itemLabel(): string
    {
        $type = $this->payment_type ?: self::TYPE_TUITION;
        $courseName = $this->enrollment?->course?->name ?? 'Curso de Formação';

        if ($type === self::TYPE_TUITION) {
            return 'Propina do Curso — '.$courseName;
        }

        if (! empty($this->description)) {
            return $type.' — '.$this->description;
        }

        return $type.' — '.$courseName;
    }

    /**
     * Devolve o montante do pagamento escrito por extenso em português (pt-AO).
     */
    public function amountInWords(): string
    {
        return AmountInWords::toKwanza($this->amount);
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
     */
    public static function generateInvoiceNumber(?int $year = null): string
    {
        return self::generateSequentialNumber('invoice_number', 'FT', $year);
    }

    /**
     * Gera o próximo número sequencial único de recibo para o ano indicado (ex: RC-2026-0001).
     */
    public static function generateReceiptNumber(?int $year = null): string
    {
        return self::generateSequentialNumber('receipt_number', 'RC', $year);
    }

    /**
     * Ponto único de geração sequencial anual com bloqueio pessimista (`lockForUpdate`)
     * e respeito integral por registos eliminados (`withTrashed`) ou anulados.
     */
    private static function generateSequentialNumber(string $column, string $code, ?int $year = null): string
    {
        $targetYear = $year ?? (int) now()->format('Y');
        $prefix = $code.'-'.$targetYear.'-';

        // Obtém o maior número já emitido no ano (incluindo registos apagados logicamente) com bloqueio de linha
        $latest = static::withTrashed()
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        // Calcula o próximo número inteiro da sequência a partir do sufixo actual
        $nextSequence = 1;
        if (is_string($latest)) {
            $suffix = substr($latest, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        // Garante unicidade caso existam lacunas ou concorrência na numeração
        do {
            $candidate = $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (static::withTrashed()->where($column, $candidate)->lockForUpdate()->exists());

        return $candidate;
    }

    /**
     * Gera uma referência de pagamento única no formato `REC-AAAAMMDD-XXXX`.
     */
    public static function generateReference(): string
    {
        $datePrefix = 'REC-'.now()->format('Ymd').'-';

        // Gera sufixos aleatórios de 4 dígitos até encontrar uma referência livre
        do {
            $candidate = $datePrefix.random_int(1000, 9999);
        } while (static::withTrashed()->where('reference', $candidate)->lockForUpdate()->exists());

        return $candidate;
    }
}
