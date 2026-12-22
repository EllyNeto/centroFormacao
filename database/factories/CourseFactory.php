<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $durationUnit = fake()->randomElement([
            Course::DURATION_UNIT_DAYS,
            Course::DURATION_UNIT_MONTHS,
        ]);

        return [
            'name' => fake()->unique()->randomElement([
                'Desenvolvimento Web com Laravel',
                'Administração de Redes Cisco (CCNA)',
                'Excel Avançado e Power BI',
                'Design Gráfico e UX/UI',
                'Cibersegurança e Protecção de Dados',
                'Informática na Óptica do Utilizador',
                'Gestão de Bases de Dados SQL',
                'Programação em Python para Dados',
                'Administração de Sistemas Linux',
                'Marketing Digital e Redes Sociais',
            ]).' — '.fake()->unique()->numberBetween(1, 999),
            'description' => fake()->sentence(14),
            'duration' => $durationUnit === Course::DURATION_UNIT_MONTHS
                ? fake()->randomElement([1, 2, 3, 4, 6])
                : fake()->randomElement([5, 10, 15, 20, 30]),
            'duration_unit' => $durationUnit,
            'status' => true,
            'value' => fake()->randomElement([25000.00, 40000.00, 45000.00, 55000.00, 65000.00, 75000.00, 85000.00]),
        ];
    }

    /**
     * Estado de curso activo.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => true,
        ]);
    }

    /**
     * Estado de curso inactivo / suspenso.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => false,
        ]);
    }
}
