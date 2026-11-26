<?php

namespace App\Models;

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
    use SoftDeletes;

    protected $table = 'enrollments';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'number_of_identify',
        'image',
        'shift',
        'status',
        'date',
        'course_id',
    ];

    protected $casts = [
        'date' => 'datetime',
        'deleted_at' => 'datetime',
    ];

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
     * Valor do curso em cêntimos inteiros.
     */
    public function courseValueCents(): int
    {
        return self::toCents($this->course?->value ?? 0);
    }

    /**
     * Soma em cêntimos inteiros dos pagamentos confirmados desta inscrição.
     */
    public function confirmedPaymentsCents(): int
    {
        $amounts = $this->relationLoaded('payments')
            ? $this->payments->where('status', Payment::STATUS_CONFIRMED)->pluck('amount')
            : $this->payments()->where('status', Payment::STATUS_CONFIRMED)->pluck('amount');

        $totalCents = 0;
        foreach ($amounts as $amount) {
            $totalCents += self::toCents($amount);
        }

        return $totalCents;
    }

    /**
     * Soma em cêntimos inteiros dos pagamentos pendentes desta inscrição.
     */
    public function pendingPaymentsCents(): int
    {
        $amounts = $this->relationLoaded('payments')
            ? $this->payments->where('status', Payment::STATUS_PENDING)->pluck('amount')
            : $this->payments()->where('status', Payment::STATUS_PENDING)->pluck('amount');

        $totalCents = 0;
        foreach ($amounts as $amount) {
            $totalCents += self::toCents($amount);
        }

        return $totalCents;
    }

    /**
     * Saldo ainda em dívida em cêntimos inteiros (nunca negativo).
     */
    public function remainingBalanceCents(): int
    {
        return max(0, $this->courseValueCents() - $this->confirmedPaymentsCents());
    }

    /**
     * Calcula o total efectivamente pago (apenas pagamentos com estado `Confirmado`).
     *
     * Reaproveita a relação já carregada em memória (`relationLoaded`) para evitar
     * consultas N+1 quando exibido em listagens ou relatórios.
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
     * Calcula o saldo ainda em dívida: `Valor do Curso - Total Confirmado` (nunca negativo).
     */
    public function remainingBalance(): float
    {
        return self::fromCents($this->remainingBalanceCents());
    }

    /**
     * Indica se o curso está totalmente pago/liquidado.
     *
     * Esta é a regra central que autoriza a confirmação de uma matrícula:
     * - Se o curso for gratuito (`value <= 0`), considera-se automaticamente liquidado;
     * - Caso contrário, exige que o somatório em cêntimos dos pagamentos confirmados atinja o valor do curso.
     */
    public function hasConfirmedPayment(): bool
    {
        $courseValueCents = $this->courseValueCents();

        if ($courseValueCents <= 0) {
            return true;
        }

        return $this->confirmedPaymentsCents() >= $courseValueCents;
    }

    /**
     * Devolve o rótulo resumido da situação financeira do candidato para exibição nas tabelas.
     */
    public function paymentStatusLabel(): string
    {
        if ($this->hasConfirmedPayment()) {
            return 'Pago';
        }

        if ($this->confirmedPaymentsTotal() > 0) {
            return 'Pagamento Parcial';
        }

        if ($this->pendingPaymentsTotal() > 0) {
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
            'Pago' => 'badge-success',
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

    public function isPaid(): bool
    {
        return $this->status === 'Pago';
    }

    public function isEnrolled(): bool
    {
        return $this->status === 'Matriculado';
    }

    public function isWaitlist(): bool
    {
        return $this->status === 'Lista de Espera';
    }

    public function isCanceled(): bool
    {
        return $this->status === 'Cancelado';
    }
}
