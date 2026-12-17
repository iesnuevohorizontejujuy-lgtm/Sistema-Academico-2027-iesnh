<?php

namespace Database\Factories;

use App\Models\Modulo;
use App\Models\PlanEstudio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Modulo>
 */
class ModuloFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $orden = fake()->numberBetween(1, 3);

        return [
            'plan_estudio_id' => PlanEstudio::factory(),
            'nombre' => "{$orden}° Año",
            'orden' => $orden,
        ];
    }
}
