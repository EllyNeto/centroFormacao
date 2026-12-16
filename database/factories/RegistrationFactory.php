<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Registration;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $academicYear = (string) now()->year;

        return [
            'registration_code' => fn (array $attributes): string => Registration::generateRegistrationCode(
                isset($attributes['academic_year']) ? (string) $attributes['academic_year'] : $academicYear
            ),
            'student_number' => null,
            'enrollment_id' => Enrollment::factory(),
            'room_id' => Room::factory(),
            'academic_year' => $academicYear,
            'registration_date' => now()->toDateString(),
            'status' => Registration::STATUS_DISABLED,
            'confirmed_at' => null,
            'notes' => null,
        ];
    }

    /**
     * Estado de matrícula desactivada (aguardando confirmação de pagamento ou desactivada).
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'student_number' => null,
            'status' => Registration::STATUS_DISABLED,
            'confirmed_at' => null,
        ]);
    }

    /**
     * Alias retrocompatível para matrícula desactivada/pendente de pagamento.
     */
    public function pending(): static
    {
        return $this->disabled();
    }

    /**
     * Estado de matrícula confirmada e activa com número oficial de estudante.
     */
    public function active(?string $studentNumber = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'student_number' => $studentNumber ?? 'EST-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'status' => Registration::STATUS_ACTIVE,
            'confirmed_at' => now(),
        ]);
    }

    /**
     * Alias retrocompatível para matrícula activa/concluída.
     */
    public function completed(?string $studentNumber = null): static
    {
        return $this->active($studentNumber);
    }

    /**
     * Alias retrocompatível para matrícula desactivada/trancada.
     */
    public function locked(?string $studentNumber = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'student_number' => $studentNumber,
            'status' => Registration::STATUS_DISABLED,
            'confirmed_at' => null,
        ]);
    }

    /**
     * Alias retrocompatível para matrícula desactivada/cancelada.
     */
    public function canceled(): static
    {
        return $this->disabled();
    }

    /**
     * Define manualmente um código codificado específico para testes determinísticos.
     */
    public function withCode(string $registrationCode): static
    {
        return $this->state(fn (array $attributes): array => [
            'registration_code' => $registrationCode,
        ]);
    }
}
