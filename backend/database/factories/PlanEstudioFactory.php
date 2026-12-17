<?php

namespace Database\Factories;

use App\Models\Carrera;
use App\Models\PlanEstudio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanEstudio>
 */
class PlanEstudioFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'carrera_id' => Carrera::factory(),
            'nombre' => 'Plan '.fake()->year(),
            'resolucion' => 'RES-'.fake()->numberBetween(100, 999),
            'cohorte_desde' => 2024,
            'cohorte_hasta' => null,
            'activo' => true,
        ];
    }
}
