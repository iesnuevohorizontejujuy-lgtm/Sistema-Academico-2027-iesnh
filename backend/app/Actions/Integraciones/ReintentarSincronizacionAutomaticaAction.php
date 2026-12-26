<?php

namespace App\Actions\Integraciones;

use App\Models\OdijSincronizacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReintentarSincronizacionAutomaticaAction
{
    public function handle(OdijSincronizacion $original, User $actor, ProgramarSincronizacionOdijAction $programar): OdijSincronizacion
    {
        return DB::transaction(function () use ($original, $actor, $programar): OdijSincronizacion {
            $estado = DB::table('odij_recuperacion_inscripciones')->where('id', 1)->lockForUpdate()->first();
            $original = OdijSincronizacion::query()->lockForUpdate()->findOrFail($original->id);

            if ($estado === null) {
                throw ValidationException::withMessages(['reintento' => 'No está inicializada la recuperación de inscripciones.']);
            }

            if (! in_array($original->tipo_operacion, ['automatica_diaria', 'automatica_inscripciones'], true)
                || ! in_array($original->estado, ['fallido', 'requiere_revision'], true)) {
                throw ValidationException::withMessages(['reintento' => 'Solo se pueden reintentar sincronizaciones automáticas fallidas o que requieran revisión.']);
            }

            if (OdijSincronizacion::query()
                ->whereIn('tipo_operacion', ['automatica_diaria', 'automatica_inscripciones'])
                ->whereIn('estado', ['pendiente', 'procesando'])
                ->exists()) {
                throw ValidationException::withMessages(['reintento' => 'Ya hay una sincronización automática pendiente o en curso.']);
            }

            $filtros = (array) $original->filtros;

            if ($original->tipo_operacion === 'automatica_inscripciones') {
                if (($filtros['inscripcion_fecha'] ?? null) !== $estado->proxima_fecha || empty($filtros['recuperar_hasta'])) {
                    throw ValidationException::withMessages(['reintento' => 'Esta fecha ya no coincide con la fecha pendiente de recuperación.']);
                }
            } elseif (empty($filtros['fecha_inscripcion_a_importar'])) {
                $filtros['fecha_inscripcion_a_importar'] = $original->created_at
                    ->copy()->timezone('America/Argentina/Buenos_Aires')->subDay()->toDateString();
            }

            $filtros['reintento_de_id'] = $original->id;

            return $programar->handle($filtros, $actor, $original->tipo_operacion);
        });
    }
}
