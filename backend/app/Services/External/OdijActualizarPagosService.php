<?php

namespace App\Services\External;

use App\Models\Alumno;
use App\Models\AlumnoCurso;
use App\Models\OdijSincronizacion;
use App\Models\OdijSincronizacionEvento;
use App\Support\AsocodijNombreNormalizer;
use Illuminate\Support\Facades\DB;

class OdijActualizarPagosService
{
    public function __construct(private readonly AsocodijAlumnosClient $client) {}

    public function actualizar(OdijSincronizacion $sincronizacion): array
    {
        $estadisticas = [
            'paginas_procesadas' => 0,
            'total_alumnos_leidos' => 0,
            'alumnos_no_encontrados' => 0,
            'inscripciones_actualizadas' => 0,
            'inscripciones_sin_cambios' => 0,
            'inscripciones_omitidas' => 0,
        ];

        $pagina = 1;
        $ultimaPagina = 1;

        do {
            $respuesta = $this->client->fetchAlumnosPage($pagina);
            $recibidaEn = hrtime(true);
            $ultimaPagina = max($ultimaPagina, $respuesta['last_page']);

            foreach ($respuesta['data'] as $payload) {
                $estadisticas['total_alumnos_leidos']++;
                $dni = AsocodijNombreNormalizer::dni(isset($payload['dni']) ? (string) $payload['dni'] : null);
                $alumno = $dni === '' ? null : Alumno::query()->where('dni', $dni)->first();

                if ($alumno === null) {
                    $estadisticas['alumnos_no_encontrados']++;

                    continue;
                }

                foreach ((array) ($payload['inscripciones'] ?? []) as $inscripcion) {
                    if (! is_array($inscripcion)) {
                        $estadisticas['inscripciones_omitidas']++;

                        continue;
                    }

                    $odijId = $inscripcion['id'] ?? null;

                    if (! is_numeric($odijId) || (int) $odijId <= 0) {
                        $estadisticas['inscripciones_omitidas']++;
                        $this->advertir($sincronizacion, $dni, 'ODIJ no informó un ID válido de inscripción; pagos omitidos.');

                        continue;
                    }

                    $resultado = DB::transaction(function () use ($alumno, $inscripcion, $odijId): string {
                        $local = AlumnoCurso::query()
                            ->where('odij_inscripcion_id', (int) $odijId)
                            ->where('alumno_id', $alumno->id)
                            ->lockForUpdate()
                            ->first();

                        if ($local === null) {
                            return 'omitida';
                        }

                        $pagos = [];
                        foreach (['matricula' => 'matricula_pagada', 'practica_profesional' => 'practica_profesional_pagada'] as $externo => $campo) {
                            if (isset($inscripcion[$externo]) && in_array($inscripcion[$externo], [true, false, 0, 1, '0', '1'], true)) {
                                $pagos[$campo] = (bool) $inscripcion[$externo];
                            }
                        }

                        if (! empty($inscripcion['cuotas']) && is_array($inscripcion['cuotas']) && collect($inscripcion['cuotas'])->every(fn ($valor): bool => in_array($valor, [true, false, 0, 1, '0', '1'], true))) {
                            $pagos['cuotas_odij'] = array_replace(
                                $local->cuotas_odij ?? [],
                                array_map(fn ($valor): bool => (bool) $valor, $inscripcion['cuotas']),
                            );
                        }

                        $local->fill($pagos);

                        if (! $local->isDirty()) {
                            return 'sin_cambios';
                        }

                        $local->save();

                        return 'actualizada';
                    });

                    match ($resultado) {
                        'actualizada' => $estadisticas['inscripciones_actualizadas']++,
                        'sin_cambios' => $estadisticas['inscripciones_sin_cambios']++,
                        default => $estadisticas['inscripciones_omitidas']++,
                    };
                }
            }

            $estadisticas['paginas_procesadas'] = $pagina;
            $sincronizacion->update([
                'progreso_actual' => $pagina,
                'progreso_total' => $ultimaPagina,
                'estadisticas' => $estadisticas,
            ]);

            $pagina++;
            if ($pagina <= $ultimaPagina) {
                $this->client->pauseBetweenPages($recibidaEn);
            }
        } while ($pagina <= $ultimaPagina);

        return $estadisticas;
    }

    private function advertir(OdijSincronizacion $sincronizacion, string $dni, string $mensaje): void
    {
        OdijSincronizacionEvento::query()->create([
            'sincronizacion_id' => $sincronizacion->id,
            'nivel' => 'warning',
            'dni' => $dni,
            'mensaje' => $mensaje,
        ]);
    }
}
