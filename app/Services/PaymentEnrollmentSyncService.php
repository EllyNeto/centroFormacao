<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Registration;

/**
 * Serviço de domínio responsável por sincronizar os estados entre Pagamento, Inscrição e Matrícula.
 *
 * Centraliza a regra de negócio principal do sistema:
 * - Quando os pagamentos confirmados liquidam o valor do curso, qualquer matrícula `Pendente`
 *   do candidato é automaticamente confirmada (`Activa` + `confirmed_at`), recebe o seu número
 *   oficial de estudante (`EST-AAAA-NNNN`, independente do ID da inscrição) e a inscrição passa
 *   a `Matriculado` (ou `Pago` se ainda não houver matrícula).
 * - Caso os pagamentos confirmados deixem de cobrir o valor do curso (ex: edição para Pendente
 *   ou expiração futura via API bancária), qualquer matrícula `Activa` regressa a `Pendente`.
 */
class PaymentEnrollmentSyncService
{
    /**
     * Reavalia a situação financeira da inscrição e aplica as transições de estado necessárias.
     *
     * @param  Enrollment  $enrollment  Inscrição cujo pagamento foi criado, editado ou confirmado.
     * @param  Registration|null  $preferredRegistration  Matrícula directamente vinculada ao pagamento (opcional).
     * @return array{is_paid: bool, confirmed_registrations: int, reverted_registrations: int, confirmed_registration_models: list<Registration>}
     */
    public function syncAfterPaymentChange(Enrollment $enrollment, ?Registration $preferredRegistration = null): array
    {
        $enrollment->load(['course', 'payments', 'registrations']);

        $isPaid = $enrollment->hasConfirmedPayment();
        $confirmedRegistrations = 0;
        $revertedRegistrations = 0;
        $confirmedRegistrationModels = [];

        if ($isPaid) {
            // Caso 1: Curso totalmente pago -> confirma matrículas pendentes e gera número oficial de estudante.
            $pendingRegistrations = $enrollment->registrations
                ->where('status', Registration::STATUS_PENDING);

            if (
                $preferredRegistration !== null
                && $preferredRegistration->enrollment_id === $enrollment->id
                && $preferredRegistration->status === Registration::STATUS_PENDING
            ) {
                $pendingRegistrations = $pendingRegistrations->push($preferredRegistration)->unique('id');
            }

            foreach ($pendingRegistrations as $registration) {
                $studentNumber = $registration->student_number
                    ?: Registration::generateStudentNumber($enrollment);

                $registration->update([
                    'student_number' => $studentNumber,
                    'status' => Registration::STATUS_ACTIVE,
                    'confirmed_at' => now(),
                ]);
                $confirmedRegistrations++;
                $confirmedRegistrationModels[] = $registration;
            }

            $enrollment->load('registrations');

            $hasConfirmedRegistration = $enrollment->registrations->contains(
                fn (Registration $registration): bool => $registration->isConfirmed()
            );

            if ($hasConfirmedRegistration) {
                if ($enrollment->status !== 'Matriculado') {
                    $enrollment->update(['status' => 'Matriculado']);
                }
            } elseif ($enrollment->status !== 'Cancelado' && $enrollment->status !== 'Pago') {
                $enrollment->update(['status' => 'Pago']);
            }
        } else {
            // Caso 2: Pagamento insuficiente -> reverte matrículas activas para Pendente.
            $activeRegistrations = $enrollment->registrations
                ->where('status', Registration::STATUS_ACTIVE);

            foreach ($activeRegistrations as $registration) {
                $registration->update([
                    'status' => Registration::STATUS_PENDING,
                    'confirmed_at' => null,
                ]);
                $revertedRegistrations++;
            }

            if (in_array($enrollment->status, ['Pago', 'Matriculado'], true)) {
                $enrollment->update(['status' => 'Pendente']);
            }
        }

        return [
            'is_paid' => $isPaid,
            'confirmed_registrations' => $confirmedRegistrations,
            'reverted_registrations' => $revertedRegistrations,
            'confirmed_registration_models' => $confirmedRegistrationModels,
        ];
    }
}
