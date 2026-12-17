<?php

namespace App\Actions\Mesas;

use App\Models\FichaPermisoExamen;
use App\Models\InscripcionMesa;

class MaterializarInscripcionesMesaAction
{
    public function handle(FichaPermisoExamen $ficha): void
    {
        $ficha->loadMissing('items');

        foreach ($ficha->items as $item) {
            $inscripcion = InscripcionMesa::query()->firstOrCreate(
                [
                    'mesa_examen_id' => $item->mesa_examen_id,
                    'alumno_id' => $ficha->alumno_id,
                ],
                [
                    'cursada_id' => $item->cursada_id,
                    'ficha_permiso_examen_id' => $ficha->id,
                    'condicion_inscripcion' => $item->condicion,
                    'estado' => 'inscripto',
                ],
            );

            if ($item->inscripcion_mesa_id !== $inscripcion->id) {
                $item->update(['inscripcion_mesa_id' => $inscripcion->id]);
            }
        }
    }
}
