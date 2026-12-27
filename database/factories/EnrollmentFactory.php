<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\IdentityDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $province = fake()->randomElement(['LA', 'BG', 'HO', 'BE', 'HA']);

        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '9'.fake()->numerify('########'),
            'document_type' => IdentityDocument::TYPE_BI,
            'number_of_identify' => sprintf(
                '%09d%s%03d',
                fake()->unique()->numberBetween(1000000, 999999999),
                $province,
                fake()->numberBetween(30, 59)
            ),
            'gender' => fake()->randomElement(Enrollment::GENDERS),
            'image' => null,
            'shift' => fake()->randomElement(Enrollment::SHIFTS),
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => Course::factory(),
            'course_fee' => 50000.00,
            'discount_amount' => 0.00,
            'discount_reason' => null,
            'fee_updated_by' => null,
            'fee_updated_at' => null,
        ];
    }

    /**
     * Estado de inscrição com propina paga (aguardando alocação em turma).
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'Pago',
        ]);
    }

    /**
     * Estado de candidato já matriculado.
     */
    public function enrolled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'Matriculado',
        ]);
    }

    /**
     * Estado de inscrição em lista de espera.
     */
    public function waitlist(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'Lista de Espera',
        ]);
    }

    /**
     * Estado de inscrição cancelada.
     */
    public function canceled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'Cancelado',
        ]);
    }

    /**
     * Associa a inscrição a um curso existente sincronizando o snapshot do valor contratado.
     */
    public function forCourse(Course $course): static
    {
        return $this->for($course)->state(fn (array $attributes): array => [
            'course_fee' => $course->value,
        ]);
    }

    /**
     * Define o turno pretendido da inscrição (`Manhã`, `Tarde`, `Noite`).
     */
    public function withShift(string $shift): static
    {
        return $this->state(fn (array $attributes): array => [
            'shift' => $shift,
        ]);
    }

    /**
     * Aplica desconto ou bolsa institucional na inscrição.
     */
    public function withDiscount(float $amount, string $reason, ?User $updatedBy = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'discount_amount' => $amount,
            'discount_reason' => $reason,
            'fee_updated_by' => $updatedBy?->id,
            'fee_updated_at' => now(),
        ]);
    }
}
