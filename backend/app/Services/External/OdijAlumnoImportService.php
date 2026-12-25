<?php

namespace App\Services\External;

use App\Actions\Integraciones\SincronizarAlumnoExternoAction;
use App\Models\Carrera;
use App\Models\Modulo;
use App\Models\OdijSincronizacion;
use App\Models\OdijSincronizacionEvento;
use App\Models\PlanEstudio;
use Illuminate\Support\Facades\DB;

class OdijAlumnoImportService
{
    public function __construct(
        private readonly AsocodijAlumnosClient $client,
        private readonly SincronizarAlumnoExternoAction $sincronizarAlumnoAction,
        private readonly OdijEquivalenciaResolver $resolver,
    ) {}

    /**
     * @return array{sincronizadas: int, creadas: int, actualizadas: int}
     */
    public function sincronizarCarreras(bool $dryRun = false): array
    {
        $carrerasOdij = $this->client->fetchCarreras();
        $creadas = 0;
        $actualizadas = 0;

        if ($dryRun) {
            return [
                'sincronizadas' => count($carrerasOdij),
                'creadas' => 0,
                'actualizadas' => 0,
            ];
        }

        DB::transaction(function () use ($carrerasOdij, &$creadas, &$actualizadas): void {
            foreach ($carrerasOdij as $item) {
                $carrera = Carrera::withTrashed()->updateOrCreate(
                    ['odij_id' => $item['id']],
                    [
                        'nombre' => trim($item['nombre']),
                        'activa' => true,
                        'deleted_at' => null,
                    ],
                );

                if ($carrera->wasRecentlyCreated) {
                    $creadas++;
                } else {
                    $actualizadas++;
                }

                if (! $carrera->planesEstudio()->exists()) {
                    $plan = PlanEstudio::query()->create([
                        'carrera_id' => $carrera->id,
                        'nombre' => 'Plan Vigente',
                        'cohorte_desde' => 2024,
                        'cohorte_hasta' => null,
                        'activo' => true,
                    ]);

                    foreach ([1 => '1° Año', 2 => '2° Año', 3 => '3° Año'] as $orden => $nombreModulo) {
                        Modulo::query()->create([
                            'plan_estudio_id' => $plan->id,
                            'nombre' => $nombreModulo,
                            'orden' => $orden,
                        ]);
                    }
                }
            }
        });

        $this->resolver->clearCache();

        return [
            'sincronizadas' => count($carrerasOdij),
            'creadas' => $creadas,
            'actualizadas' => $actualizadas,
        ];
    }

    /**
     * @param  array{
     *     dni?: string|null,
     *     nombre?: string|null,
     *     search?: string|null,
     *     inscripcion_fecha?: string|null,
     *     solo_inscripciones_fecha?: string|null,
     *     carrera?: string|null,
     *     periodo_desde?: int|string|null,
     *     periodo_hasta?: int|string|null,
     *     turno?: string|null,
     *     sync_carreras?: bool
     * }  $filtros
     * @param  (callable(int, int): void)|null  $progreso
     * @return array{
     *     paginas_procesadas: int,
     *     total_alumnos_leidos: int,
     *     alumnos_por_periodo: array<int, int>,
     *     creados: int,
     *     actualizados: int,
     *     omitidos: int,
     *     users_creados: int,
     *     inscripciones_procesadas: int,
     *     inscripciones_omitidas: int,
     *     cursos_creados: int,
     *     carreras_sincronizadas: int,
     *     advertencias: list<string>
     * }
     */
    public function importar(
        array $filtros = [],
        bool $dryRun = false,
        ?OdijSincronizacion $sincronizacion = null,
        ?callable $progreso = null,
    ): array {
        $estadisticas = [
            'paginas_procesadas' => 0,
            'total_alumnos_leidos' => 0,
            'alumnos_por_periodo' => [2024 => 0, 2025 => 0, 2026 => 0],
            'creados' => 0,
            'actualizados' => 0,
            'omitidos' => 0,
            'users_creados' => 0,
            'inscripciones_procesadas' => 0,
            'inscripciones_omitidas' => 0,
            'cursos_creados' => 0,
            'carreras_sincronizadas' => 0,
            'advertencias' => [],
        ];

        if (! empty($filtros['sync_carreras'])) {
            $syncCarreras = $this->sincronizarCarreras($dryRun);
            $estadisticas['carreras_sincronizadas'] = $syncCarreras['sincronizadas'];
        }

        $page = 1;
        $alumnosPorPeriodo = [2024 => [], 2025 => [], 2026 => []];
        $lastPage = 1;
        $apiFilters = array_intersect_key($filtros, array_flip(['dni', 'nombre', 'search', 'inscripcion_fecha']));

        do {
            $response = $this->client->fetchAlumnosPage($page, $apiFilters);
            $pageReceivedAt = hrtime(true);
            $lastPage = max($lastPage, $response['last_page']);

            if ($page === 1 && $progreso !== null) {
                $progreso(0, $lastPage);
            }

            if ($sincronizacion !== null && $sincronizacion->progreso_total === 0) {
                $sincronizacion->update(['progreso_total' => $lastPage]);
            }

            foreach ($response['data'] as $payloadAlumno) {
                $estadisticas['total_alumnos_leidos']++;

                $resultado = $this->sincronizarAlumnoAction->handle($payloadAlumno, $filtros, $dryRun);

                foreach ($resultado['periodos_encontrados'] as $periodo) {
                    if (isset($alumnosPorPeriodo[$periodo])) {
                        $alumnosPorPeriodo[$periodo][$resultado['dni']] = true;
                        $estadisticas['alumnos_por_periodo'][$periodo] = count($alumnosPorPeriodo[$periodo]);
                    }
                }

                match ($resultado['status']) {
                    'creado' => $estadisticas['creados']++,
                    'actualizado' => $estadisticas['actualizados']++,
                    default => $estadisticas['omitidos']++,
                };

                if ($resultado['user_created']) {
                    $estadisticas['users_creados']++;
                }

                $estadisticas['inscripciones_procesadas'] += $resultado['inscripciones_procesadas'];
                $estadisticas['inscripciones_omitidas'] += $resultado['inscripciones_omitidas'];
                $estadisticas['cursos_creados'] += $resultado['cursos_creados'];

                foreach ($resultado['advertencias'] as $mensaje) {
                    if (count($estadisticas['advertencias']) < 100) {
                        $estadisticas['advertencias'][] = $mensaje;
                    }

                    if ($sincronizacion !== null && ! $dryRun) {
                        OdijSincronizacionEvento::query()->create([
                            'sincronizacion_id' => $sincronizacion->id,
                            'nivel' => 'warning',
                            'dni' => $resultado['dni'] !== '' ? $resultado['dni'] : null,
                            'mensaje' => $mensaje,
                            'created_at' => now(),
                        ]);
                    }
                }
            }

            $estadisticas['paginas_procesadas'] = $page;

            if ($sincronizacion !== null) {
                $sincronizacion->update([
                    'progreso_actual' => $page,
                    'progreso_total' => $lastPage,
                    'estadisticas' => $estadisticas,
                ]);
            }

            if ($progreso !== null) {
                $progreso($page, $lastPage);
            }

            $page++;

            if ($page <= $lastPage) {
                $this->client->pauseBetweenPages($pageReceivedAt);
            }
        } while ($page <= $lastPage);

        return $estadisticas;
    }
}
