<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo de Matrícula (`Registration`).
 *
 * Vincula uma inscrição (`Enrollment`) a uma turma (`Room`) num determinado ano lectivo.
 * A confirmação da matrícula (`Activa` / `Concluída`) está estritamente condicionada
 * à validação do pagamento do curso; enquanto não for paga, permanece como `Pendente`
 * e ainda não recebe número oficial de estudante (`student_number`).
 */
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory, SoftDeletes;

    /** Matrícula pré-registada aguardando confirmação do pagamento (sem nº de estudante). */
    public const STATUS_PENDING = 'Pendente';

    /** Matrícula confirmada e activa (pagamento validado; recebe nº oficial de estudante). */
    public const STATUS_ACTIVE = 'Activa';

    /** Formação concluída com aproveitamento. */
    public const STATUS_COMPLETED = 'Concluída';

    /** Matrícula temporariamente suspensa. */
    public const STATUS_LOCKED = 'Trancada';

    /** Matrícula cancelada (liberta a vaga na turma). */
    public const STATUS_CANCELED = 'Cancelada';

    /**
     * Lista completa de estados permitidos para validação e filtros.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACTIVE,
        self::STATUS_COMPLETED,
        self::STATUS_LOCKED,
        self::STATUS_CANCELED,
    ];

    protected $table = 'registrations';

    protected $fillable = [
        'student_number',
        'enrollment_id',
        'room_id',
        'academic_year',
        'registration_date',
        'status',
        'confirmed_at',
        'notes',
    ];

    protected $casts = [
        'registration_date' => 'date',
        'confirmed_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Inscrição / candidato associado a esta matrícula.
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * Turma atribuída a esta matrícula.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Pagamentos associados directamente a esta matrícula.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Código interno da matrícula (ex: MAT-0001).
     */
    public function formattedCode(): string
    {
        return 'MAT-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Devolve o número oficial de estudante (ex: EST-2026-0001) quando já atribuído,
     * ou um rótulo informativo enquanto a matrícula aguarda confirmação de pagamento.
     */
    public function displayStudentNumber(): string
    {
        return $this->student_number ?: 'Por atribuir';
    }

    /**
     * Gera ou reutiliza o número oficial de estudante (`EST-AAAA-NNNN`), totalmente
     * independente do ID da inscrição (`enrollments.id`).
     *
     * Regras:
     * 1. Se o mesmo estudante (mesmo número de BI) já recebeu um `student_number` numa
     *    matrícula anterior confirmada, mantém o mesmo número institucional permanente;
     * 2. Caso contrário, gera o próximo número sequencial do ano (`EST-2026-0001`, `EST-2026-0002`, ...),
     *    garantindo que candidatos que se inscrevem mas não pagam nunca consomem números de estudante.
     */
    public static function generateStudentNumber(Enrollment $enrollment, ?int $year = null): string
    {
        // Reutiliza o número oficial caso este BI já seja estudante confirmado no centro.
        if (! empty($enrollment->number_of_identify)) {
            $existingNumber = static::withTrashed()
                ->whereNotNull('student_number')
                ->whereHas('enrollment', function ($query) use ($enrollment): void {
                    $query->where('number_of_identify', $enrollment->number_of_identify);
                })
                ->lockForUpdate()
                ->value('student_number');

            if (is_string($existingNumber) && $existingNumber !== '') {
                return $existingNumber;
            }
        }

        $targetYear = $year ?? (int) now()->format('Y');
        $prefix = 'EST-'.$targetYear.'-';

        $latestNumber = static::withTrashed()
            ->where('student_number', 'like', $prefix.'%')
            ->orderByDesc('student_number')
            ->lockForUpdate()
            ->value('student_number');

        $nextSequence = 1;
        if (is_string($latestNumber)) {
            $suffix = substr($latestNumber, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        do {
            $candidate = $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (static::withTrashed()->where('student_number', $candidate)->lockForUpdate()->exists());

        return $candidate;
    }

    /**
     * Indica se a matrícula já está oficialmente confirmada (`Activa` ou `Concluída`).
     */
    public function isConfirmed(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_COMPLETED], true);
    }

    /**
     * Indica se a matrícula ainda está pendente de pagamento/confirmação.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Verifica através da inscrição associada se o pagamento já está confirmado.
     */
    public function hasConfirmedPayment(): bool
    {
        return $this->enrollment?->hasConfirmedPayment() ?? false;
    }

    /**
     * Devolve o pagamento mais recente associado a esta matrícula (ou à sua inscrição).
     */
    public function latestPayment(): ?Payment
    {
        if ($this->relationLoaded('payments') && $this->payments->isNotEmpty()) {
            return $this->payments->sortByDesc('id')->first();
        }

        if ($this->relationLoaded('enrollment') && $this->enrollment?->relationLoaded('payments')) {
            return $this->enrollment->payments->sortByDesc('id')->first();
        }

        return $this->payments()->latest('id')->first()
            ?? $this->enrollment?->payments()->latest('id')->first();
    }

    /**
     * Classe CSS do badge de estado da matrícula.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'badge-success',
            self::STATUS_COMPLETED => 'badge-info',
            self::STATUS_PENDING => 'badge-warning',
            self::STATUS_LOCKED => 'badge-secondary',
            self::STATUS_CANCELED => 'badge-danger',
            default => 'badge-secondary',
        };
    }
}
