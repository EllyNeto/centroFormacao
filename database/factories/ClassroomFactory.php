<?php

namespace Database\Factories;

use App\Models\Classroom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number_of_classroom' => fake()->unique()->numberBetween(100, 999),
            'capacity' => fake()->randomElement([15, 16, 18, 20, 25, 30]),
            'description' => fake()->randomElement([
                'Laboratório de Informática equipado com estações de trabalho e projector HD.',
                'Sala de Formação climatizada com quadro interactivo.',
                'Laboratório de Redes e Infra-estrutura com bancadas práticas.',
                'Auditório de Formação Teórica e Seminários.',
            ]),
        ];
    }
}
