<?php

namespace App\Models;

use App\Support\IdentityDocument;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de Inscrição / Candidatura (`Enrollment`).
 *
 * Representa a pré-inscrição de um candidato num curso específico.
 * Concentra os cálculos financeiros do candidato (total pago, pendente, saldo em dívida
 * e verificação de liquidação) utilizados pela matrícula e pela tesouraria.
 */
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Géneros oficiais aceites na ficha do formando.
     *
     * @var list<string>
     */
    public const GENDERS = [
        'Masculino',
        'Feminino',
    ];

    /**
     * Estados administrativos possíveis de uma inscrição.
     *
     * @var list<string>
     */
    public const STATUSES = [
        'Pendente',
        'Pago',
        'Matriculado',
        'Lista de Espera',
        'Cancelado',
    ];

    /**
     * Turnos disponíveis para as inscrições.
     *
     * @var list<string>
     */
    public const SHIFTS = [
        'Manhã',
        'Tarde',
        'Noite',
    ];

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'enrollments';

    /** Valores predefinidos para atributos não preenchidos explicitamente. */
    protected $attributes = [
        'document_type' => IdentityDocument::TYPE_BI,
    ];

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'document_type',
        'number_of_identify',
        'gender',
        'image',
        'shift',
        'status',
        'date',
        'course_id',
        'course_fee',
        'discount_amount',
        'discount_reason',
        'fee_updated_by',
        'fee_updated_at',
    ];

    /** Conversões automáticas de tipos para datas e valores monetários. */
    protected $casts = [
        'date' => 'datetime',
        'course_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'fee_updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Utilizador (administrador) que alterou o valor contratado ou desconto desta inscrição.
     */
    public function feeUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fee_updated_by');
    }

    /**
     * Curso escolhido nesta inscrição (define o valor base da propina).
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Matrículas associadas a esta inscrição.
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Todos os pagamentos/facturas registados para esta inscrição.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Código formatado da inscrição (ex: INS-0001).
     */
    public function formattedCode(): string
    {
        return 'INS-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Resolve o tipo de documento válido desta inscrição (predefinição: `bi`).
     */
    public function resolvedDocumentType(): string
    {
        return IdentityDocument::resolveType($this->document_type);
    }

    /**
     * Devolve o rótulo legível do tipo de documento desta inscrição.
     */
    public function documentTypeLabel(bool $short = false): string
    {
        return $short
            ? IdentityDocument::shortLabel($this->document_type)
            : IdentityDocument::label($this->document_type);
    }

    /**
     * Formata tipo e número do documento (ex.: "BI: 007654321LA045" ou "Passaporte: N1234567").
     */
    public function formattedDocument(): string
    {
        return IdentityDocument::format($this->document_type, $this->number_of_identify);
    }

    /**
     * Converte um montante monetário em Kwanzas para cêntimos inteiros,
     * evitando erros de precisão de ponto flutuante em somas e comparações.
     */
    public static function toCents(float|int|string|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        return (int) round(((float) $amount) * 100);
    }

    /**
     * Converte cêntimos inteiros de volta para representação decimal em Kwanzas.
     */
    public static function fromCents(int $cents): float
    {
        return round($cents / 100, 2);
    }

    /**
     * Valor contratado do curso em cêntimos inteiros (snapshot fixo na inscrição com fallback ao preço actual do curso).
     */
    public function courseValueCents(): int
    {
        if ($this->course_fee !== null) {
            return self::toCents($this->course_fee);
        }

        return self::toCents($this->course?->value ?? 0);
    }

    /**
     * Valor contratado do curso em Kwanzas.
     */
    public function effectiveCourseFee(): float
    {
        return self::fromCents($this->courseValueCents());
    }

    /**
     * Valor de desconto/bolsa aplicado à inscrição em cêntimos inteiros.
     */
    public function discountCents(): int
    {
        return min($this->courseValueCents(), max(0, self::toCents($this->discount_amount ?? 0)));
    }

    /**
     * Valor de desconto/bolsa em Kwanzas.
     */
    public function effectiveDiscountAmount(): float
    {
        return self::fromCents($this->discountCents());
    }

    /**
     * Valor líquido devido da propina (`Valor Contratado - Desconto`) em cêntimos inteiros.
     */
    public function netCourseFeeCents(): int
    {
        return max(0, $this->courseValueCents() - $this->discountCents());
    }

    /**
     * Valor líquido devido da propina em Kwanzas.
     */
    public function netCourseFee(): float
    {
        return self::fromCents($this->netCourseFeeCents());
    }

    /**
     * Soma em cêntimos inteiros dos pagamentos confirmados de PROPINA DO CURSO.
     */
    public function confirmedTuitionPaymentsCents(): int
    {
        return $this->sumConfirmedPaymentsCents(tuitionOnly: true);
    }

    /**
     * Soma em cêntimos inteiros dos pagamentos confirmados de TAXAS / VALORES ADICIONAIS.
     */
    public function confirmedExtraPaymentsCents(): int
    {
        return $this->sumConfirmedPaymentsCents(tuitionOnly: false);
    }

    /**
     * Soma em cêntimos os pagamentos confirmados filtrando por propina (`true`) ou taxas extras (`false`).
     */
    private function sumConfirmedPaymentsCents(bool $tuitionOnly): int
    {
        // Reaproveita a relação já carregada em memória quando disponível para evitar consultas extras
        $payments = $this->relationLoaded('payments')
            ? $this->payments->where('status', Payment::STATUS_CONFIRMED)
            : $this->payments()->where('status', Payment::STATUS_CONFIRMED)->get(['amount', 'payment_type']);

        // Acumula apenas os pagamentos da categoria pedida (propina ou taxas adicionais)
        $totalCents = 0;
        foreach ($payments as $payment) {
            $isTuition = ($payment->payment_type ?: Payment::TYPE_TUITION) === Payment::TYPE_TUITION;
            if ($isTuition === $tuitionOnly) {
                $totalCents += self::toCents($payment->amount);
            }
        }

        return $totalCents;
    }

    /**
     * Soma em cêntimos inteiros de TODOS os pagamentos confirmados (propina + taxas adicionais).
     */
    public function confirmedPaymentsCents(): int
    {
        return $this->confirmedTuitionPaymentsCents() + $this->confirmedExtraPaymentsCents();
    }

    /**
     * Soma em cêntimos inteiros dos pagamentos pendentes desta inscrição.
     */
    public function pendingPaymentsCents(): int
    {
        // Obtém apenas os montantes de pagamentos pendentes (em memória ou via query)
        $amounts = $this->relationLoaded('payments')
            ? $this->payments->where('status', Payment::STATUS_PENDING)->pluck('amount')
            : $this->payments()->where('status', Payment::STATUS_PENDING)->pluck('amount');

        // Soma os valores convertidos em cêntimos inteiros
        $totalCents = 0;
        foreach ($amounts as $amount) {
            $totalCents += self::toCents($amount);
        }

        return $totalCents;
    }

    /**
     * Saldo ainda em dívida da propina em cêntimos inteiros (nunca negativo).
     */
    public function remainingBalanceCents(): int
    {
        return max(0, $this->netCourseFeeCents() - $this->confirmedTuitionPaymentsCents());
    }

    /**
     * Saldo a favor (crédito informativo) quando a propina paga excede o valor líquido devido.
     */
    public function creditBalanceCents(): int
    {
        return max(0, $this->confirmedTuitionPaymentsCents() - $this->netCourseFeeCents());
    }

    /**
     * Total confirmado de propina do curso em Kwanzas.
     */
    public function confirmedTuitionPaymentsTotal(): float
    {
        return self::fromCents($this->confirmedTuitionPaymentsCents());
    }

    /**
     * Total confirmado de taxas / valores adicionais em Kwanzas.
     */
    public function confirmedExtraPaymentsTotal(): float
    {
        return self::fromCents($this->confirmedExtraPaymentsCents());
    }

    /**
     * Calcula o total efectivamente pago (todos os pagamentos `Confirmado`).
     */
    public function confirmedPaymentsTotal(): float
    {
        return self::fromCents($this->confirmedPaymentsCents());
    }

    /**
     * Calcula o total em pagamentos registados mas ainda no estado `Pendente`.
     */
    public function pendingPaymentsTotal(): float
    {
        return self::fromCents($this->pendingPaymentsCents());
    }

    /**
     * Calcula o saldo ainda em dívida da propina: `Valor Líquido - Propina Confirmada` (nunca negativo).
     */
    public function remainingBalance(): float
    {
        return self::fromCents($this->remainingBalanceCents());
    }

    /**
     * Calcula o saldo a favor (crédito informativo) em Kwanzas.
     */
    public function creditBalance(): float
    {
        return self::fromCents($this->creditBalanceCents());
    }

    /**
     * Indica se a propina do curso está totalmente paga/liquidada.
     *
     * Regra central de domínio:
     * - Apenas pagamentos confirmados do tipo `Propina do Curso` liquidam o curso e confirmam a matrícula;
     * - Taxas adicionais (Certificado, Material, Taxa de Inscrição, Outro) nunca liquidam a propina.
     */
    public function hasConfirmedPayment(): bool
    {
        $netFeeCents = $this->netCourseFeeCents();

        if ($netFeeCents <= 0) {
            return true;
        }

        return $this->confirmedTuitionPaymentsCents() >= $netFeeCents;
    }

    /**
     * Devolve o rótulo resumido da situação financeira do candidato para exibição nas tabelas.
     */
    public function paymentStatusLabel(): string
    {
        // Verifica primeiro se a propina está integralmente liquidada (com ou sem crédito excedente)
        if ($this->hasConfirmedPayment()) {
            return $this->creditBalanceCents() > 0 ? 'Pago (Crédito)' : 'Pago';
        }

        // Caso exista algum valor confirmado mas ainda falte saldo, indica pagamento parcial
        if ($this->confirmedTuitionPaymentsCents() > 0) {
            return 'Pagamento Parcial';
        }

        // Caso existam apenas lançamentos por validar, indica pagamento pendente
        if ($this->pendingPaymentsCents() > 0) {
            return 'Pagamento Pendente';
        }

        return 'Por Pagar';
    }

    /**
     * Classe CSS do badge correspondente ao estado financeiro (`paymentStatusLabel`).
     */
    public function paymentStatusBadgeClass(): string
    {
        return match ($this->paymentStatusLabel()) {
            'Pago', 'Pago (Crédito)' => 'badge-success',
            'Pagamento Parcial' => 'badge-info',
            'Pagamento Pendente' => 'badge-warning',
            default => 'badge-danger',
        };
    }

    /**
     * Classe CSS do badge de estado administrativo da inscrição.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'Pago' => 'badge-success',
            'Matriculado' => 'badge-info',
            'Lista de Espera' => 'badge-secondary',
            'Cancelado' => 'badge-danger',
            default => 'badge-warning',
        };
    }

    /**
     * Indica se a inscrição se encontra no estado `Pago`.
     */
    public function isPaid(): bool
    {
        return $this->status === 'Pago';
    }

    /**
     * Indica se o candidato já possui matrícula confirmada (`Matriculado`).
     */
    public function isEnrolled(): bool
    {
        return $this->status === 'Matriculado';
    }

    /**
     * Indica se a inscrição está em `Lista de Espera`.
     */
    public function isWaitlist(): bool
    {
        return $this->status === 'Lista de Espera';
    }

    /**
     * Indica se a inscrição foi cancelada.
     */
    public function isCanceled(): bool
    {
        return $this->status === 'Cancelado';
    }
}
