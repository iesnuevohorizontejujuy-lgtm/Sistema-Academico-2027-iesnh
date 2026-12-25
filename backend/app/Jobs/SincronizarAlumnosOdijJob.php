<?php

namespace App\Jobs;

use App\Actions\Integraciones\ProgramarSincronizacionOdijAction;
use App\Models\OdijSincronizacion;
use App\Models\OdijSincronizacionEvento;
use App\Services\External\OdijAlumnoImportService;
use App\Services\External\OdijActualizarPagosService;
use App\Services\External\OdijRecuperacionInscripcionesService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class SincronizarAlumnosOdijJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $uniqueFor = 1800;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $sincronizacionId,
        bool $automatica = false,
    ) {
        if ($automatica) {
            $this->timeout = 3000;
            $this->uniqueFor = 3060;
            $this->tries = 1;
        }
    }

    public function uniqueId(): string
    {
        return "odij-sync-{$this->sincronizacionId}";
    }

    public function handle(OdijAlumnoImportService $importService, OdijActualizarPagosService $pagosService, ProgramarSincronizacionOdijAction $programar, OdijRecuperacionInscripcionesService $recuperacion): void
    {
        $sincronizacion = OdijSincronizacion::query()->findOrFail($this->sincronizacionId);

        $sincronizacion->update([
            'estado' => 'procesando',
            'iniciado_at' => now(),
        ]);

        $estadisticas = $sincronizacion->tipo_operacion === 'automatica_diaria'
            ? $pagosService->actualizar($sincronizacion)
            : $importService->importar(
                filtros: (array) ($sincronizacion->filtros ?? []),
                dryRun: false,
                sincronizacion: $sincronizacion,
            );

        DB::transaction(function () use ($sincronizacion, $estadisticas, $programar, $recuperacion): void {
            $sincronizacion = OdijSincronizacion::query()->lockForUpdate()->findOrFail($sincronizacion->id);
            $tieneOmisiones = $sincronizacion->tipo_operacion === 'automatica_inscripciones'
                && (($estadisticas['inscripciones_omitidas'] ?? 0) > 0 || ($estadisticas['omitidos'] ?? 0) > 0);
            $sincronizacion->update([
                'estado' => $tieneOmisiones ? 'requiere_revision' : 'completado',
                'estadisticas' => $estadisticas,
                'finalizado_at' => now(),
            ]);

            if ($tieneOmisiones) {
                return;
            }

            if ($sincronizacion->tipo_operacion === 'automatica_inscripciones' && isset($sincronizacion->filtros['recuperar_hasta'])) {
                $recuperacion->completarFecha($sincronizacion->filtros['inscripcion_fecha']);
                $recuperacion->programarSiguiente($sincronizacion->filtros['recuperar_hasta'], $sincronizacion->id, $programar);

                return;
            }

            if ($sincronizacion->tipo_operacion !== 'automatica_diaria') {
                return;
            }

            $fecha = $sincronizacion->filtros['fecha_inscripcion_a_importar']
                ?? $sincronizacion->created_at->copy()->timezone('America/Argentina/Buenos_Aires')->subDay()->toDateString();
            $recuperacion->inicializar($fecha);
            $recuperacion->programarSiguiente($fecha, $sincronizacion->id, $programar);
        });
    }

    public function failed(?Throwable $exception): void
    {
        $sincronizacion = OdijSincronizacion::query()->find($this->sincronizacionId);

        if ($sincronizacion === null) {
            return;
        }

        $sincronizacion->update([
            'estado' => 'fallido',
            'finalizado_at' => now(),
        ]);

        OdijSincronizacionEvento::query()->create([
            'sincronizacion_id' => $sincronizacion->id,
            'nivel' => 'error',
            'mensaje' => $exception?->getMessage() ?? 'Error desconocido durante la sincronización ODIJ.',
            'created_at' => now(),
        ]);
    }
}
