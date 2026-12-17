<?php

namespace Database\Factories;

use App\Models\Clase;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Materia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Clase>
 */
class ClaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curso_id' => Curso::factory(),
            'materia_id' => Materia::factory(),
            'docente_id' => Docente::factory(),
            'cupo_maximo' => 50,
            'activa' => true,
        ];
    }
}
