<?php

namespace Database\Factories;

use App\Models\Carrera;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Carrera>
 */
class CarreraFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'odij_id' => fake()->unique()->numberBetween(1000, 99999),
            'nombre' => strtoupper(fake()->unique()->words(4, true)),
            'resolucion' => 'RES-'.fake()->numberBetween(100, 999).'-E-2024',
            'activa' => true,
        ];
    }
}
