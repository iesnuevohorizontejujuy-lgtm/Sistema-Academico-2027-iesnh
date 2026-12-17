<?php

namespace App\Actions\Mesas;

use App\Enums\LlamadoExamen;
use App\Models\ConvocatoriaExamen;
use App\Models\Materia;
use App\Models\MesaExamen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerarMesasPorConvocatoriaAction
{
    /**
     * @param  Collection<int, Materia>  $materias
     * @param  array{
     *     fecha: string,
     *     hora?: string|null,
     *     fecha_limite_inscripcion?: string|null,
     *     llamado?: string,
     *     turno?: string|null,
     *     ciclo_lectivo?: int,
     *     aula?: string|null,
     *     presidente_id?: int|null,
     *     vocal1_id?: int|null,
     *     vocal2_id?: int|null
     * }  $datos
     * @return Collection<int, MesaExamen>
     */
    public function handle(ConvocatoriaExamen $convocatoria, Collection $materias, array $datos): Collection
    {
        $llamado = (string) ($datos['llamado'] ?? LlamadoExamen::PrimerLlamado->value);
        $cicloLectivo = (int) ($datos['ciclo_lectivo'] ?? $convocatoria->fecha_inicio?->year ?? date('Y'));

        return DB::transaction(function () use ($convocatoria, $materias, $datos, $llamado, $cicloLectivo): Collection {
            $mesas = collect();

            foreach ($materias as $materia) {
                $mesa = MesaExamen::query()->firstOrCreate(
                    [
                        'convocatoria_id' => $convocatoria->id,
                        'materia_id' => $materia->id,
                        'llamado' => $llamado,
                        'fecha' => $datos['fecha'],
                    ],
                    [
                        'hora' => $datos['hora'] ?? null,
                        'fecha_limite_inscripcion' => $datos['fecha_limite_inscripcion'] ?? null,
                        'turno' => $datos['turno'] ?? null,
                        'ciclo_lectivo' => $cicloLectivo,
                        'aula' => $datos['aula'] ?? null,
                        'presidente_id' => $datos['presidente_id'] ?? null,
                        'vocal1_id' => $datos['vocal1_id'] ?? null,
                        'vocal2_id' => $datos['vocal2_id'] ?? null,
                        'estado' => 'abierta',
                    ],
                );

                $mesas->push($mesa);
            }

            return $mesas;
        });
    }
}
