<?php

namespace Database\Factories;

use App\Enums\RegimenAprobacion;
use App\Enums\RegimenMateria;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\Modulo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Materia>
 */
class MateriaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'carrera_id' => Carrera::factory(),
            'modulo_id' => Modulo::factory(),
            'nombre' => fake()->words(3, true),
            'codigo' => strtoupper(fake()->bothify('MAT-###')),
            'anio' => 1,
            'orden' => fake()->numberBetween(1, 10),
            'regimen' => RegimenMateria::Anual,
            'regimen_aprobacion' => RegimenAprobacion::PromocionExamenFinal,
            'es_practica_profesional' => false,
            'horas_catedra' => 4,
            'horas_totales' => 128,
            'activa' => true,
        ];
    }
}
