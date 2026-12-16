<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Room;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $shift = fake()->randomElement(['Manhã', 'Tarde', 'Noite']);

        [$startTime, $endTime] = match ($shift) {
            'Tarde' => ['14:00', '17:00'],
            'Noite' => ['18:00', '20:30'],
            default => ['08:00', '11:00'],
        };

        return [
            'name' => 'Turma '.fake()->bothify('??-###').' — '.$shift.' '.now()->year,
            'course_id' => Course::factory(),
            'teacher_id' => Teacher::factory(),
            'classroom_id' => Classroom::factory(),
            'max_capacity' => 20,
            'status' => 'Aberta',
            'shift' => $shift,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'start_date' => now()->copy()->startOfMonth()->toDateString(),
            'end_date' => now()->copy()->addMonths(3)->endOfMonth()->toDateString(),
            'days_of_week' => ['Segunda-feira', 'Quarta-feira', 'Sexta-feira'],
        ];
    }

    /**
     * Define o turno da turma (`Manhã`, `Tarde`, `Noite`) ajustando o horário padrão compatível.
     */
    public function withShift(string $shift): static
    {
        [$startTime, $endTime] = match ($shift) {
            'Tarde' => ['14:00', '17:00'],
            'Noite' => ['18:00', '20:30'],
            default => ['08:00', '11:00'],
        };

        return $this->state(fn (array $attributes): array => [
            'shift' => $shift,
            'start_time' => $startTime,
            'end_time' => $endTime,
        ]);
    }

    /**
     * Estado de turma aberta para novas matrículas.
     */
    public function open(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'Aberta',
        ]);
    }

    /**
     * Estado de turma em curso.
     */
    public function ongoing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'Em curso',
        ]);
    }

    /**
     * Estado de turma concluída.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'Concluída',
            'start_date' => now()->copy()->subMonths(5)->startOfMonth()->toDateString(),
            'end_date' => now()->copy()->subMonths(3)->endOfMonth()->toDateString(),
        ]);
    }
}
