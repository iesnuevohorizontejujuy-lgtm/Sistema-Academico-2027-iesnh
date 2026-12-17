<?php

namespace App\Jobs;

use App\Models\OdijSincronizacion;
use App\Models\OdijSincronizacionEvento;
use App\Services\External\OdijAlumnoImportService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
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
    ) {}

    public function uniqueId(): string
    {
        return "odij-sync-{$this->sincronizacionId}";
    }

    public function handle(OdijAlumnoImportService $importService): void
    {
        $sincronizacion = OdijSincronizacion::query()->findOrFail($this->sincronizacionId);

        $sincronizacion->update([
            'estado' => 'procesando',
            'iniciado_at' => now(),
        ]);

        $estadisticas = $importService->importar(
            filtros: (array) ($sincronizacion->filtros ?? []),
            dryRun: false,
            sincronizacion: $sincronizacion,
        );

        $sincronizacion->update([
            'estado' => 'completado',
            'estadisticas' => $estadisticas,
            'finalizado_at' => now(),
        ]);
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
