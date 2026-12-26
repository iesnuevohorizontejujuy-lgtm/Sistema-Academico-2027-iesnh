<?php

use App\Actions\Integraciones\ProgramarSincronizacionOdijAction;
use App\Services\External\OdijRecuperacionInscripcionesService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    $fecha = now('America/Argentina/Buenos_Aires')->subDay()->toDateString();
    app(OdijRecuperacionInscripcionesService::class)->inicializar($fecha);

    DB::transaction(function () use ($fecha): void {
        DB::table('odij_recuperacion_inscripciones')->where('id', 1)->lockForUpdate()->first();

        if (\App\Models\OdijSincronizacion::query()
            ->whereIn('tipo_operacion', ['automatica_diaria', 'automatica_inscripciones'])
            ->whereIn('estado', ['pendiente', 'procesando'])
            ->exists()) {
            return;
        }

        app(ProgramarSincronizacionOdijAction::class)->handle(
            filtros: ['fecha_inscripcion_a_importar' => $fecha],
            tipoOperacion: 'automatica_diaria',
        );
    });
})
    ->name('odij-sincronizacion-diaria')
    ->timezone('America/Argentina/Buenos_Aires')
    ->dailyAt('00:00')
    ->onOneServer()
    ->withoutOverlapping();
