<?php

namespace App\Actions\Inscripcion;

use App\Models\Cursada;
use App\Models\OrdenInscripcionMateria;

class MaterializarCursadasOrdenAction
{
    public function handle(OrdenInscripcionMateria $orden): void
    {
        $orden->loadMissing('items');

        foreach ($orden->items as $item) {
            $cursada = Cursada::query()->firstOrCreate(
                [
                    'alumno_id' => $orden->alumno_id,
                    'clase_id' => $item->clase_id,
                    'ciclo_lectivo' => $orden->ciclo_lectivo,
                ],
                [
                    'orden_inscripcion_id' => $orden->id,
                    'modalidad' => 'regular',
                    'es_recursada' => $item->es_recursada,
                    'tipo_inscripcion' => $item->tipo_inscripcion,
                    'estado' => 'cursando',
                ],
            );

            if ($item->cursada_id !== $cursada->id) {
                $item->update(['cursada_id' => $cursada->id]);
            }
        }
    }
}
