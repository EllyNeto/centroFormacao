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
        return [
            'student_number' => null,
            'enrollment_id' => Enrollment::factory(),
            'room_id' => Room::factory(),
            'academic_year' => (string) now()->year,
            'registration_date' => now()->toDateString(),
            'status' => Registration::STATUS_PENDING,
            'confirmed_at' => null,
            'notes' => null,
        ];
    }

    /**
     * Estado de matrícula pendente de pagamento.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'student_number' => null,
            'status' => Registration::STATUS_PENDING,
            'confirmed_at' => null,
        ]);
    }

    /**
     * Estado de matrícula confirmada e activa.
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
     * Estado de matrícula concluída.
     */
    public function completed(?string $studentNumber = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'student_number' => $studentNumber ?? 'EST-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'status' => Registration::STATUS_COMPLETED,
            'confirmed_at' => now(),
        ]);
    }

    /**
     * Estado de matrícula trancada.
     */
    public function locked(?string $studentNumber = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'student_number' => $studentNumber ?? 'EST-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'status' => Registration::STATUS_LOCKED,
            'confirmed_at' => now(),
        ]);
    }

    /**
     * Estado de matrícula cancelada.
     */
    public function canceled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'student_number' => null,
            'status' => Registration::STATUS_CANCELED,
            'confirmed_at' => null,
        ]);
    }
}
