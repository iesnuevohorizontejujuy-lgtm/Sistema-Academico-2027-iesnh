<?php

namespace App\Actions\Academico;

use App\Models\Curso;
use App\Models\Materia;

class GenerarComisionesCursoAction
{
    public function handle(Curso $curso): int
    {
        $materias = Materia::query()
            ->where('carrera_id', $curso->carrera_id)
            ->where('modulo_id', $curso->modulo_id)
            ->where('activa', true)
            ->pluck('id');

        $creadas = 0;

        foreach ($materias as $materiaId) {
            $clase = $curso->clases()->firstOrCreate(
                ['materia_id' => $materiaId],
                ['activa' => true],
            );

            if ($clase->wasRecentlyCreated) {
                $creadas++;
            }
        }

        return $creadas;
    }
}
