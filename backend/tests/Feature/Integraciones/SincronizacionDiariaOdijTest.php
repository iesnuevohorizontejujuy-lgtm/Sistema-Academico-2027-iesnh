<?php

use App\Actions\Integraciones\ProgramarSincronizacionOdijAction;
use App\Actions\Integraciones\ReintentarSincronizacionAutomaticaAction;
use App\Jobs\SincronizarAlumnosOdijJob;
use App\Models\Alumno;
use App\Models\Curso;
use App\Models\OdijSincronizacion;
use App\Models\User;
use App\Services\External\OdijActualizarPagosService;
use App\Services\External\OdijAlumnoImportService;
use App\Services\External\OdijRecuperacionInscripcionesService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    config()->set('services.asocodij.base_url', 'https://odij.test/api/v1');
    config()->set('services.asocodij.token', 'simulado');
    config()->set('services.asocodij.page_delay_ms', 0);
    config()->set('services.asocodij.inscripciones_desde', null);
    Http::preventStrayRequests();
    Queue::fake();
});

it('recupera fechas pendientes en orden después de completar pagos', function (): void {
    Http::fake(['odij.test/*' => Http::response(['data' => [], 'meta' => ['current_page' => 1, 'last_page' => 1]])]);
    $recuperacion = app(OdijRecuperacionInscripcionesService::class);
    $recuperacion->inicializar('2026-12-22');
    $pagos = OdijSincronizacion::query()->create([
        'origen' => 'api_odij', 'tipo_operacion' => 'automatica_diaria', 'estado' => 'pendiente',
        'filtros' => ['fecha_inscripcion_a_importar' => '2026-12-24'],
    ]);

    $ejecutar = function (OdijSincronizacion $registro): void {
        (new SincronizarAlumnosOdijJob($registro->id))->handle(
            app(OdijAlumnoImportService::class),
            app(OdijActualizarPagosService::class),
            app(ProgramarSincronizacionOdijAction::class),
            app(OdijRecuperacionInscripcionesService::class),
        );
    };

    $ejecutar($pagos);
    foreach (['2026-12-22', '2026-12-23', '2026-12-24'] as $fecha) {
        $pendiente = OdijSincronizacion::query()->where('tipo_operacion', 'automatica_inscripciones')->where('estado', 'pendiente')->firstOrFail();
        expect($pendiente->filtros['inscripcion_fecha'])->toBe($fecha);
        $ejecutar($pendiente);
        expect($pendiente->fresh()->estado)->toBe('completado');
    }

    expect(DB::table('odij_recuperacion_inscripciones')->where('id', 1)->value('proxima_fecha'))->toBe('2026-12-25')
        ->and(OdijSincronizacion::query()->where('tipo_operacion', 'automatica_inscripciones')->where('estado', 'pendiente')->count())->toBe(0);
});

it('actualiza pagos existentes sin crear alumnos ni cursos', function (): void {
    $alumno = Alumno::factory()->create(['dni' => '40111222']);
    $curso = Curso::factory()->create();
    $inscripcion = $curso->alumnoCursos()->create([
        'alumno_id' => $alumno->id, 'ciclo_lectivo' => $curso->ciclo_lectivo,
        'odij_inscripcion_id' => 12345, 'matricula_pagada' => false, 'cuotas_odij' => [1 => true, 2 => false],
    ]);
    $sincronizacion = OdijSincronizacion::query()->create([
        'origen' => 'api_odij', 'tipo_operacion' => 'automatica_diaria', 'estado' => 'procesando',
    ]);
    Http::fake(['odij.test/*' => Http::response(['data' => [
        ['dni' => '40111222', 'inscripciones' => [['id' => 12345, 'matricula' => true, 'cuotas' => [2 => true]]]],
        ['dni' => '40999888', 'inscripciones' => [['id' => 12346, 'matricula' => true]]],
    ], 'meta' => ['current_page' => 1, 'last_page' => 1]])]);

    $resultado = app(OdijActualizarPagosService::class)->actualizar($sincronizacion);

    expect($inscripcion->fresh()->matricula_pagada)->toBeTrue()
        ->and($inscripcion->fresh()->cuotas_odij)->toBe([1 => true, 2 => true])
        ->and($resultado['inscripciones_actualizadas'])->toBe(1)
        ->and($resultado['alumnos_no_encontrados'])->toBe(1)
        ->and(Alumno::query()->count())->toBe(1)
        ->and(Curso::query()->count())->toBe(1);
});

it('conserva la fecha pendiente cuando una inscripción requiere revisión', function (): void {
    Http::fake(['odij.test/*' => Http::response(['data' => [[
        'dni' => '40111222', 'nombre_completo' => 'TEST, ALUMNO',
        'inscripciones' => [['id' => 12345, 'fecha' => '2026-12-22', 'periodo' => '2026', 'curso' => '1 ANO', 'carrera' => 'CARRERA SIN EQUIVALENCIA']],
    ]], 'meta' => ['current_page' => 1, 'last_page' => 1]])]);
    $recuperacion = app(OdijRecuperacionInscripcionesService::class);
    $recuperacion->inicializar('2026-12-22');
    $registro = OdijSincronizacion::query()->create([
        'origen' => 'api_odij', 'tipo_operacion' => 'automatica_inscripciones', 'estado' => 'pendiente',
        'filtros' => ['inscripcion_fecha' => '2026-12-22', 'solo_inscripciones_fecha' => '2026-12-22', 'recuperar_hasta' => '2026-12-24'],
    ]);

    (new SincronizarAlumnosOdijJob($registro->id))->handle(
        app(OdijAlumnoImportService::class), app(OdijActualizarPagosService::class),
        app(ProgramarSincronizacionOdijAction::class), $recuperacion,
    );

    expect($registro->fresh()->estado)->toBe('requiere_revision')
        ->and(DB::table('odij_recuperacion_inscripciones')->where('id', 1)->value('proxima_fecha'))->toBe('2026-12-22')
        ->and(Alumno::query()->count())->toBe(0);
});

it('reintenta una sincronización fallida conservando la fecha y evitando duplicados', function (): void {
    app(OdijRecuperacionInscripcionesService::class)->inicializar('2026-12-25');
    $usuario = User::factory()->create();
    $original = OdijSincronizacion::query()->create([
        'origen' => 'api_odij', 'tipo_operacion' => 'automatica_diaria', 'estado' => 'fallido',
        'filtros' => ['fecha_inscripcion_a_importar' => '2026-12-25'],
    ]);
    $accion = app(ReintentarSincronizacionAutomaticaAction::class);
    $programar = app(ProgramarSincronizacionOdijAction::class);
    $nueva = $accion->handle($original, $usuario, $programar);

    expect($nueva->estado)->toBe('pendiente')
        ->and($nueva->filtros['fecha_inscripcion_a_importar'])->toBe('2026-12-25')
        ->and($nueva->filtros['reintento_de_id'])->toBe($original->id)
        ->and($original->fresh()->estado)->toBe('fallido');

    expect(fn () => $accion->handle($original, $usuario, $programar))->toThrow(ValidationException::class);
    expect(OdijSincronizacion::query()->count())->toBe(2);
});
