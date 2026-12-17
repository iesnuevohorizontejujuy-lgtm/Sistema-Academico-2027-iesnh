<?php

namespace App\Services\Actas;

use App\Contracts\Actas\ActaVolanteInscriptosProvider;
use App\Models\FichaPermisoExamen;
use App\Models\InscripcionMesa;
use App\Models\MesaExamen;
use Illuminate\Support\Collection;

class EloquentActaVolanteInscriptosProvider implements ActaVolanteInscriptosProvider
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function resolveForMesa(MesaExamen $mesa, ?string $condicion = null): Collection
    {
        $inscripciones = InscripcionMesa::query()
            ->where('mesa_examen_id', $mesa->id)
            ->when($condicion !== null && $condicion !== '' && $condicion !== 'todas', fn ($query) => $query->where('condicion_inscripcion', $condicion))
            ->with(['alumno', 'fichaPermisoExamen'])
            ->get();

        $nomina = collect();
        $alumnosIncluidos = [];

        foreach ($inscripciones as $inscripcion) {
            $alumno = $inscripcion->alumno;
            $dni = (string) $alumno->dni;
            $identityKey = hash('sha256', "alumno:{$alumno->id}");
            $alumnosIncluidos[$alumno->id] = true;

            $nomina->push([
                'identity_key' => $identityKey,
                'alumno_id' => $alumno->id,
                'dni' => $dni,
                'apellido' => (string) $alumno->apellido,
                'nombres' => (string) $alumno->nombre,
                'condicion' => (string) $inscripcion->condicion_inscripcion,
                'origen_resuelto' => $inscripcion->fichaPermisoExamen?->alta_administrativa_por_id !== null
                    ? 'alta_administrativa'
                    : 'inscripcion_sga',
                'estado_academico' => (string) $inscripcion->estado,
                'nota_snapshot' => $inscripcion->nota !== null ? (float) $inscripcion->nota : null,
                'fuentes' => [
                    [
                        'sistema' => 'sga_inscripcion_mesa',
                        'source_key' => hash('sha256', "inscripcion_mesa:{$inscripcion->id}"),
                        'inscripcion_mesa_id' => $inscripcion->id,
                        'ficha_permiso_examen_id' => $inscripcion->ficha_permiso_examen_id,
                        'external_reference' => $inscripcion->fichaPermisoExamen?->public_token,
                        'snapshot' => [
                            'estado' => $inscripcion->estado,
                            'nota' => $inscripcion->nota,
                            'condicion' => $inscripcion->condicion_inscripcion,
                        ],
                    ],
                ],
            ]);
        }

        if ($mesa->convocatoria_id !== null) {
            $fichasSinItems = FichaPermisoExamen::query()
                ->where('convocatoria_id', $mesa->convocatoria_id)
                ->where('status', 'approved')
                ->doesntHave('items')
                ->with('alumno')
                ->get();

            foreach ($fichasSinItems as $ficha) {
                if (isset($alumnosIncluidos[$ficha->alumno_id])) {
                    continue;
                }

                $coincideMesa = collect((array) $ficha->materias)->first(function (array $item) use ($mesa, $condicion): bool {
                    $matchesMesa = isset($item['mesa_examen_id'])
                        ? (int) $item['mesa_examen_id'] === $mesa->id
                        : ((int) ($item['materia_id'] ?? 0) === $mesa->materia_id);

                    if (! $matchesMesa) {
                        return false;
                    }

                    if ($condicion !== null && $condicion !== '' && $condicion !== 'todas') {
                        return mb_strtolower((string) ($item['condicion'] ?? ''), 'UTF-8') === mb_strtolower($condicion, 'UTF-8');
                    }

                    return true;
                });

                if ($coincideMesa === null) {
                    continue;
                }

                $alumnosIncluidos[$ficha->alumno_id] = true;
                $nomina->push([
                    'identity_key' => hash('sha256', "alumno:{$ficha->alumno_id}"),
                    'alumno_id' => $ficha->alumno_id,
                    'dni' => (string) $ficha->dni,
                    'apellido' => (string) $ficha->apellido,
                    'nombres' => (string) $ficha->nombres,
                    'condicion' => (string) ($coincideMesa['condicion'] ?? 'regular'),
                    'origen_resuelto' => 'ficha_legacy',
                    'estado_academico' => 'inscripto',
                    'nota_snapshot' => null,
                    'fuentes' => [
                        [
                            'sistema' => 'sga_ficha_manual',
                            'source_key' => hash('sha256', "ficha:{$ficha->id}:mesa:{$mesa->id}"),
                            'inscripcion_mesa_id' => null,
                            'ficha_permiso_examen_id' => $ficha->id,
                            'external_reference' => $ficha->public_token,
                            'snapshot' => $coincideMesa,
                        ],
                    ],
                ]);
            }
        }

        return $nomina
            ->sortBy(static fn (array $row): array => [
                mb_strtolower($row['apellido'], 'UTF-8'),
                mb_strtolower($row['nombres'], 'UTF-8'),
                $row['dni'],
            ])
            ->values();
    }
}
