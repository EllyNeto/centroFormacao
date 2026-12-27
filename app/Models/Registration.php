<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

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

    /** Matrícula activa (pagamento validado; recebe nº oficial de estudante). */
    public const STATUS_ACTIVE = 'Activo';

    /** Matrícula desactivada (sem confirmação ou desactivada; liberta vaga na turma). */
    public const STATUS_DISABLED = 'Desactivado';

    /** Alias de compatibilidade para referências legadas ao estado pendente. */
    public const STATUS_PENDING = self::STATUS_DISABLED;

    /** Alias de compatibilidade para referências legadas ao estado concluído. */
    public const STATUS_COMPLETED = self::STATUS_ACTIVE;

    /** Alias de compatibilidade para referências legadas ao estado trancado. */
    public const STATUS_LOCKED = self::STATUS_DISABLED;

    /** Alias de compatibilidade para referências legadas ao estado cancelado. */
    public const STATUS_CANCELED = self::STATUS_DISABLED;

    /**
     * Lista completa de estados permitidos para validação e filtros.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_DISABLED,
    ];

    /**
     * Estados de matrícula que qualificam o formando como confirmado/elegível.
     *
     * @var list<string>
     */
    public const CONFIRMED_STATUSES = [
        self::STATUS_ACTIVE,
        'Activa',
        'Concluída',
    ];

    /** Comprimento numérico do bloco codificado da matrícula (`MAT-AAAA-NNNNNN`). */
    private const CODE_MIN_NUMBER = 100000;

    private const CODE_MAX_NUMBER = 999999;

    /** Cache em memória da existência da coluna `registration_code` para compatibilidade pré-migração. */
    private static ?bool $hasCodeColumn = null;

    /** Tabela associada ao modelo na base de dados. */
    protected $table = 'registrations';

    /** Campos permitidos para atribuição em massa. */
    protected $fillable = [
        'registration_code',
        'student_number',
        'enrollment_id',
        'room_id',
        'academic_year',
        'registration_date',
        'status',
        'confirmed_at',
        'notes',
    ];

    /**
     * Gera automaticamente o identificador codificado da matrícula antes de persistir.
     */
    protected static function booted(): void
    {
        static::creating(function (self $registration): void {
            if (empty($registration->registration_code) && self::hasRegistrationCodeColumn()) {
                $registration->registration_code = self::generateRegistrationCode($registration->academic_year);
            }
        });
    }

    /** Conversões automáticas de tipos para datas da matrícula. */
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
     * Identificador codificado da matrícula (ex: MAT-2026-482917), independente do ID da base de dados.
     */
    public function formattedCode(): string
    {
        if (is_string($this->registration_code) && $this->registration_code !== '') {
            return $this->registration_code;
        }

        $year = self::resolveCodeYear($this->academic_year);
        $secret = function_exists('app') && app()->bound('config')
            ? (string) config('app.key', 'registration-code-secret')
            : 'registration-code-secret';
        $seed = 'registration:'.($this->id ?? spl_object_id($this)).':'.($this->enrollment_id ?? '').':'.$year;
        $hash = hash_hmac('sha256', $seed, $secret, true);
        $unpacked = unpack('Nvalue', substr($hash, 0, 4));
        $range = (self::CODE_MAX_NUMBER - self::CODE_MIN_NUMBER) + 1;
        $numericSuffix = self::CODE_MIN_NUMBER + (($unpacked['value'] ?? 0) % $range);

        return 'MAT-'.$year.'-'.$numericSuffix;
    }

    /**
     * Gera um identificador codificado único no formato `MAT-AAAA-NNNNNN`
     * com números combinados gerados aleatoriamente, totalmente desacoplado do ID da base de dados.
     */
    public static function generateRegistrationCode(?string $academicYear = null): string
    {
        $year = self::resolveCodeYear($academicYear);
        $checkUniqueness = self::hasRegistrationCodeColumn();

        do {
            $suffix = (string) random_int(self::CODE_MIN_NUMBER, self::CODE_MAX_NUMBER);
            $candidate = 'MAT-'.$year.'-'.$suffix;
        } while (
            $checkUniqueness
            && static::withTrashed()->where('registration_code', $candidate)->exists()
        );

        return $candidate;
    }

    /**
     * Extrai o ano de 4 dígitos para o prefixo do código de matrícula.
     */
    private static function resolveCodeYear(?string $academicYear): string
    {
        if (is_string($academicYear) && preg_match('/\b(\d{4})\b/', $academicYear, $matches) === 1) {
            return $matches[1];
        }

        return date('Y');
    }

    /**
     * Verifica de forma segura se a coluna `registration_code` já existe na tabela.
     */
    private static function hasRegistrationCodeColumn(): bool
    {
        if (self::$hasCodeColumn !== null) {
            return self::$hasCodeColumn;
        }

        try {
            if (! function_exists('app') || ! app()->bound('db')) {
                return false;
            }

            self::$hasCodeColumn = Schema::hasColumn((new static)->getTable(), 'registration_code');
        } catch (\Throwable) {
            return false;
        }

        return self::$hasCodeColumn;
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

        // Procura o maior número sequencial de estudante já atribuído no ano alvo
        $latestNumber = static::withTrashed()
            ->where('student_number', 'like', $prefix.'%')
            ->orderByDesc('student_number')
            ->lockForUpdate()
            ->value('student_number');

        // Incrementa a sequência com base no último sufixo numérico encontrado
        $nextSequence = 1;
        if (is_string($latestNumber)) {
            $suffix = substr($latestNumber, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        // Garante que o número gerado ainda não foi atribuído mesmo sob concorrência
        do {
            $candidate = $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (static::withTrashed()->where('student_number', $candidate)->lockForUpdate()->exists());

        return $candidate;
    }

    /**
     * Indica se a matrícula está activa/confirmada (`Activo`).
     */
    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Indica se a matrícula está desactivada (`Desactivado`).
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_DISABLED;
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
        // Verifica primeiro os pagamentos já carregados directamente na matrícula
        if ($this->relationLoaded('payments') && $this->payments->isNotEmpty()) {
            return $this->payments->sortByDesc('id')->first();
        }

        // Em seguida, verifica os pagamentos carregados através da inscrição associada
        if ($this->relationLoaded('enrollment') && $this->enrollment?->relationLoaded('payments')) {
            return $this->enrollment->payments->sortByDesc('id')->first();
        }

        // Sem relações pré-carregadas, consulta o pagamento mais recente na base de dados
        return $this->payments()->latest('id')->first()
            ?? $this->enrollment?->payments()->latest('id')->first();
    }

    /**
     * Classe CSS do badge de estado da matrícula.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE, 'Activa', 'Concluída' => 'badge-success',
            self::STATUS_DISABLED, 'Pendente', 'Trancada', 'Cancelada' => 'badge-danger',
            default => 'badge-secondary',
        };
    }

    /**
     * Filtra apenas formandos finalistas (matrícula confirmada numa turma com estado `Concluída`).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeGraduates(Builder $query): Builder
    {
        return $query
            ->whereIn('status', self::CONFIRMED_STATUSES)
            ->whereHas('room', static function (Builder $roomQuery): void {
                $roomQuery->where('status', 'Concluída');
            });
    }

    /**
     * Indica se o formando possui estatuto de finalista elegível para emissão de certificado.
     */
    public function isGraduate(): bool
    {
        return in_array($this->status, self::CONFIRMED_STATUSES, true)
            && $this->room?->status === 'Concluída';
    }

    /**
     * Código único do certificado do finalista (ex.: `CERT-2026-482917`), derivado do código de matrícula.
     */
    public function certificateCode(): string
    {
        $code = $this->formattedCode();

        if (str_starts_with($code, 'MAT-')) {
            return 'CERT-'.substr($code, 4);
        }

        return 'CERT-'.$code;
    }

    /**
     * Assinatura criptográfica (HMAC-SHA256 truncada a 16 caracteres hex) que comprova a autenticidade
     * do certificado emitido pelo Centro de Formação.
     */
    public function certificateVerificationHash(): string
    {
        $secret = function_exists('app') && app()->bound('config')
            ? (string) config('app.key', 'certificate-verification-secret')
            : 'certificate-verification-secret';

        $payload = implode('|', [
            'certificate',
            (string) ($this->id ?? ''),
            $this->certificateCode(),
            (string) ($this->student_number ?? ''),
            (string) ($this->enrollment_id ?? ''),
            (string) ($this->room_id ?? ''),
            (string) ($this->enrollment?->course_id ?? $this->room?->course_id ?? ''),
        ]);

        return strtoupper(substr(hash_hmac('sha256', $payload, $secret), 0, 16));
    }

    /**
     * Código de validação formatado em blocos de 4 caracteres (ex.: `A4F9-8C2E-1B7D-90E3`).
     */
    public function formattedCertificateHash(): string
    {
        return implode('-', str_split($this->certificateVerificationHash(), 4));
    }

    /**
     * Verifica em tempo constante se o hash informado corresponde à assinatura oficial deste certificado.
     */
    public function hasValidCertificateHash(?string $hash): bool
    {
        $normalized = strtoupper((string) preg_replace('/[^A-Fa-f0-9]/', '', (string) $hash));

        if ($normalized === '') {
            return false;
        }

        return hash_equals($this->certificateVerificationHash(), $normalized);
    }

    /**
     * Data oficial de conclusão usada no certificado (prioriza o fim da turma e depois a data de confirmação).
     */
    public function certificateCompletionDate(): CarbonInterface
    {
        return $this->room?->end_date
            ?? $this->confirmed_at
            ?? $this->registration_date
            ?? now();
    }

    /**
     * Localiza um finalista através do código do certificado (`CERT-AAAA-NNNNNN`) ou matrícula (`MAT-AAAA-NNNNNN`).
     */
    public static function findGraduateByCertificateCode(string $code): ?self
    {
        $normalized = strtoupper((string) preg_replace('/\s+/', '', trim($code)));

        if ($normalized === '') {
            return null;
        }

        $registrationCode = str_starts_with($normalized, 'CERT-')
            ? 'MAT-'.substr($normalized, 5)
            : $normalized;

        $baseQuery = static::query()
            ->graduates()
            ->with([
                'enrollment.course',
                'room.course',
                'room.teacher',
                'room.classroom',
            ]);

        if (self::hasRegistrationCodeColumn()) {
            $match = (clone $baseQuery)
                ->where('registration_code', $registrationCode)
                ->first();

            if ($match !== null) {
                return $match;
            }
        }

        return $baseQuery
            ->get()
            ->first(static fn (self $registration): bool => $registration->certificateCode() === $normalized || $registration->formattedCode() === $registrationCode);
    }
}
