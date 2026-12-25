<?php

namespace App\Services\External;

use App\Actions\Integraciones\ProgramarSincronizacionOdijAction;
use App\Models\OdijSincronizacion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OdijRecuperacionInscripcionesService
{
    public function inicializar(string $fechaPredeterminada): void
    {
        $fecha = config('services.asocodij.inscripciones_desde') ?: $fechaPredeterminada;
        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $fecha);

        if ($parsed === false || $parsed->format('Y-m-d') !== $fecha || $fecha > $fechaPredeterminada) {
            throw ValidationException::withMessages(['fecha' => 'ASOCODIJ_INSCRIPCIONES_DESDE debe ser una fecha válida no posterior a ayer (AAAA-MM-DD).']);
        }

        DB::table('odij_recuperacion_inscripciones')->insertOrIgnore([
            'id' => 1,
            'proxima_fecha' => $fecha,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function programarSiguiente(string $hasta, int $origenId, ProgramarSincronizacionOdijAction $programar): void
    {
        DB::transaction(function () use ($hasta, $origenId, $programar): void {
            $estado = DB::table('odij_recuperacion_inscripciones')->where('id', 1)->lockForUpdate()->first();

            if ($estado === null || $estado->proxima_fecha > $hasta) {
                return;
            }

            $enCurso = OdijSincronizacion::query()
                ->where('tipo_operacion', 'automatica_inscripciones')
                ->whereIn('estado', ['pendiente', 'procesando'])
                ->exists();

            if ($enCurso) {
                return;
            }

            $programar->handle(
                filtros: [
                    'inscripcion_fecha' => $estado->proxima_fecha,
                    'solo_inscripciones_fecha' => $estado->proxima_fecha,
                    'sincronizacion_origen_id' => $origenId,
                    'recuperar_hasta' => $hasta,
                ],
                tipoOperacion: 'automatica_inscripciones',
            );
        });
    }

    public function completarFecha(string $fecha): void
    {
        $estado = DB::table('odij_recuperacion_inscripciones')->where('id', 1)->lockForUpdate()->first();

        if ($estado === null || $estado->proxima_fecha !== $fecha) {
            throw ValidationException::withMessages(['fecha' => 'La fecha procesada no coincide con la fecha pendiente de recuperación.']);
        }

        DB::table('odij_recuperacion_inscripciones')->where('id', 1)->update([
            'proxima_fecha' => CarbonImmutable::parse($fecha)->addDay()->toDateString(),
            'updated_at' => now(),
        ]);
    }
}
