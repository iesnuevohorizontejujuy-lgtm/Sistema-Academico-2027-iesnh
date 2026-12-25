<?php

namespace App\Actions\Integraciones;

use App\Jobs\SincronizarAlumnosOdijJob;
use App\Models\OdijSincronizacion;
use App\Models\User;

class ProgramarSincronizacionOdijAction
{
    /**
     * @param  array<string, mixed>  $filtros
     */
    public function handle(array $filtros, ?User $actor = null, string $tipoOperacion = 'manual'): OdijSincronizacion
    {
        $sincronizacion = OdijSincronizacion::query()->create([
            'origen' => 'api_odij',
            'tipo_operacion' => $tipoOperacion,
            'estado' => 'pendiente',
            'filtros' => $filtros,
            'progreso_actual' => 0,
            'progreso_total' => 0,
            'iniciado_por_id' => $actor?->id,
        ]);

        SincronizarAlumnosOdijJob::dispatch($sincronizacion->id, $tipoOperacion === 'automatica_diaria');

        return $sincronizacion;
    }
}
