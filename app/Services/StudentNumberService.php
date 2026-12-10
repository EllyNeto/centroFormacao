<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Registration;

/**
 * Serviço de domínio responsável pela geração e gestão do número oficial de estudante.
 *
 * Centraliza a regra de negócio do número institucional (`EST-AAAA-NNNN`), que antes
 * estava embutida no modelo `Registration`, garantindo:
 * - Reutilização do mesmo número para um estudante (mesmo BI) já confirmado anteriormente;
 * - Geração sequencial por ano lectivo (`EST-2026-0001`, `EST-2026-0002`, ...);
 * - Bloqueio pessimista (`lockForUpdate`) para evitar duplicidades em concorrência;
 * - Independência em relação ao ID da inscrição (`enrollments.id`).
 */
final class StudentNumberService
{
    /**
     * Gera ou reutiliza o número oficial de estudante (`EST-AAAA-NNNN`).
     *
     * Regras:
     * 1. Se o mesmo estudante (mesmo número de BI) já recebeu um `student_number` numa
     *    matrícula anterior confirmada, mantém o mesmo número institucional permanente;
     * 2. Caso contrário, gera o próximo número sequencial do ano,
     *    garantindo que candidatos que se inscrevem mas não pagam nunca consomem números.
     *
     * @param  Enrollment  $enrollment  Inscrição do candidato.
     * @param  int|null    $year        Ano lectivo (predefinição: ano atual).
     * @return string
     */
    public function generate(Enrollment $enrollment, ?int $year = null): string
    {
        // Reutiliza o número oficial caso este BI já seja estudante confirmado no centro.
        if (! empty($enrollment->number_of_identify)) {
            $existingNumber = Registration::withTrashed()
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

        $latestNumber = Registration::withTrashed()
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
        } while (Registration::withTrashed()->where('student_number', $candidate)->lockForUpdate()->exists());

        return $candidate;
    }
}
