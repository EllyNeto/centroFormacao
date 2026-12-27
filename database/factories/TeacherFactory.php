<?php

namespace Database\Factories;

use App\Models\Teacher;
use App\Support\IdentityDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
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
            'document_type' => IdentityDocument::TYPE_BI,
            'number_of_identify' => sprintf(
                '%09d%s%03d',
                fake()->unique()->numberBetween(1000000, 999999999),
                $province,
                fake()->numberBetween(30, 59)
            ),
            'email' => fake()->unique()->safeEmail(),
            'gender' => fake()->randomElement(['Masculino', 'Feminino']),
            'specialization' => fake()->randomElement([
                'Engenharia de Software e PHP/Laravel',
                'Redes de Computadores e Segurança Cisco',
                'Análise de Dados e Business Intelligence',
                'Design Digital e Experiência do Utilizador',
                'Cibersegurança e Administração Linux',
                'Produtividade e Sistemas de Escritório',
            ]),
            'specialization_2' => null,
            'specialization_3' => null,
            'phone' => '9'.fake()->numerify('########'),
            'image' => null,
        ];
    }
}
