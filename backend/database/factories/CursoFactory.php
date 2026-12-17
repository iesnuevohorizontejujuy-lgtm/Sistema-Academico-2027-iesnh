<?php

namespace Database\Factories;

use App\Enums\Turno;
use App\Models\Carrera;
use App\Models\Curso;
use App\Models\Modulo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Curso>
 */
class CursoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'carrera_id' => Carrera::factory(),
            'modulo_id' => Modulo::factory(),
            'ciclo_lectivo' => 2026,
            'nombre' => '1º División',
            'turno' => Turno::Tarde,
            'estado' => 'activo',
        ];
    }
}
