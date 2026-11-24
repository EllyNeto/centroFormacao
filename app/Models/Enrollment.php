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
     * Calcula o total efectivamente pago (apenas pagamentos com estado `Confirmado`).
     *
     * Reaproveita a relação já carregada em memória (`relationLoaded`) para evitar
     * consultas N+1 quando exibido em listagens ou relatórios.
     */
    public function confirmedPaymentsTotal(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments
                ->where('status', Payment::STATUS_CONFIRMED)
                ->sum('amount');
        }

        return (float) $this->payments()
            ->where('status', Payment::STATUS_CONFIRMED)
            ->sum('amount');
    }

    /**
     * Calcula o total em pagamentos registados mas ainda no estado `Pendente`.
     */
    public function pendingPaymentsTotal(): float
    {
        if ($this->relationLoaded('payments')) {
            return (float) $this->payments
                ->where('status', Payment::STATUS_PENDING)
                ->sum('amount');
        }

        return (float) $this->payments()
            ->where('status', Payment::STATUS_PENDING)
            ->sum('amount');
    }

    /**
     * Calcula o saldo ainda em dívida: `Valor do Curso - Total Confirmado` (nunca negativo).
     */
    public function remainingBalance(): float
    {
        $courseValue = (float) ($this->course?->value ?? 0);

        return max(0.0, round($courseValue - $this->confirmedPaymentsTotal(), 2));
    }

    /**
     * Indica se o curso está totalmente pago/liquidado.
     *
     * Esta é a regra central que autoriza a confirmação de uma matrícula:
     * - Se o curso for gratuito (`value <= 0`), considera-se automaticamente liquidado;
     * - Caso contrário, exige que o somatório dos pagamentos confirmados atinja o valor do curso.
     */
    public function hasConfirmedPayment(): bool
    {
        $courseValue = (float) ($this->course?->value ?? 0);

        if ($courseValue <= 0) {
            return true;
        }

        return $this->confirmedPaymentsTotal() >= $courseValue;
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
