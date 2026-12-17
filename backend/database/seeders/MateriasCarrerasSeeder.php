<?php

namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Materia;
use App\Models\MateriaCorrelativa;
use App\Models\Modulo;
use App\Models\PlanEstudio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class MateriasCarrerasSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/materias_carreras_iesnh.json');

        /** @var list<array{
         *     odij_id: int,
         *     prod_carrera_id: int,
         *     nombre: string,
         *     resolucion: ?string,
         *     materias: list<array{
         *         ref: string,
         *         nombre: string,
         *         codigo: ?string,
         *         anio: int,
         *         orden: int,
         *         regimen: string,
         *         regimen_aprobacion: string,
         *         es_practica_profesional: bool,
         *         horas_catedra: ?int,
         *         horas_totales: ?int
         *     }>,
         *     correlativas: list<array{
         *         materia_ref: string,
         *         correlativa_ref: string,
         *         condicion: string
         *     }>
         * }> $catalogo */
        $catalogo = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($catalogo as $entry) {
            DB::transaction(function () use ($entry): void {
                $carrera = Carrera::query()->where('odij_id', $entry['odij_id'])->first();

                if ($carrera === null) {
                    throw new RuntimeException(
                        "Carrera con odij_id {$entry['odij_id']} no encontrada. Ejecutá primero CarrerasOdijSeeder.",
                    );
                }

                /** @var PlanEstudio $plan */
                $plan = PlanEstudio::query()
                    ->where('carrera_id', $carrera->id)
                    ->where('activo', true)
                    ->orderBy('id')
                    ->firstOrFail();

                if ($entry['resolucion'] !== null && $entry['resolucion'] !== '') {
                    if ($carrera->resolucion === null) {
                        $carrera->update(['resolucion' => $entry['resolucion']]);
                    }

                    if ($plan->resolucion === null) {
                        $plan->update(['resolucion' => $entry['resolucion']]);
                    }
                }

                /** @var Collection<int, Modulo> $modulosPorOrden */
                $modulosPorOrden = $plan->modulos()->get()->keyBy('orden');

                /** @var array<string, int> $refToId */
                $refToId = [];

                foreach ($entry['materias'] as $mat) {
                    /** @var Modulo|null $modulo */
                    $modulo = $modulosPorOrden->get($mat['anio']);

                    if ($modulo === null) {
                        throw new RuntimeException(
                            "Módulo para año {$mat['anio']} no encontrado en el plan #{$plan->id} de {$carrera->nombre}.",
                        );
                    }

                    $materia = Materia::query()->updateOrCreate(
                        [
                            'carrera_id' => $carrera->id,
                            'modulo_id' => $modulo->id,
                            'nombre' => $mat['nombre'],
                        ],
                        [
                            'codigo' => $mat['codigo'],
                            'anio' => $mat['anio'],
                            'orden' => $mat['orden'],
                            'regimen' => $mat['regimen'],
                            'regimen_aprobacion' => $mat['regimen_aprobacion'],
                            'es_practica_profesional' => $mat['es_practica_profesional'],
                            'horas_catedra' => $mat['horas_catedra'],
                            'horas_totales' => $mat['horas_totales'],
                            'activa' => true,
                        ],
                    );

                    $refToId[$mat['ref']] = $materia->id;
                }

                foreach ($entry['correlativas'] as $corr) {
                    $materiaId = $refToId[$corr['materia_ref']] ?? null;
                    $correlativaId = $refToId[$corr['correlativa_ref']] ?? null;

                    if ($materiaId === null || $correlativaId === null) {
                        continue;
                    }

                    MateriaCorrelativa::query()->updateOrCreate(
                        [
                            'materia_id' => $materiaId,
                            'correlativa_id' => $correlativaId,
                        ],
                        [
                            'condicion' => $corr['condicion'],
                        ],
                    );
                }
            });
        }
    }
}
