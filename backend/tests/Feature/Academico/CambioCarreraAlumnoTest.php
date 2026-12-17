<?php

use App\Actions\Academico\CambiarCarreraAlumnoAction;
use App\Actions\Academico\GuardarRegistroHistoriaAcademicaAction;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCarreraCambio;
use App\Models\Analitico;
use App\Models\AuditLog;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Materia;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

it('cambia de carrera cerrando cursadas activas, preservando analíticos, creando equivalencias y registrando auditoría', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $carreraOrigen = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $planOrigen = $carreraOrigen->planesEstudio()->firstOrFail();
    $modOrigen = $planOrigen->modulos()->where('orden', 1)->firstOrFail();

    $carreraDestino = Carrera::query()->where('odij_id', 133)->firstOrFail();
    $planDestino = $carreraDestino->planesEstudio()->firstOrFail();
    $modDestino = $planDestino->modulos()->where('orden', 1)->firstOrFail();

    $matOrigenAprobada = Materia::factory()->create([
        'carrera_id' => $carreraOrigen->id,
        'modulo_id' => $modOrigen->id,
        'nombre' => 'Matemática I',
    ]);
    $matOrigenCursando = Materia::factory()->create([
        'carrera_id' => $carreraOrigen->id,
        'modulo_id' => $modOrigen->id,
        'nombre' => 'Programación I',
    ]);

    $matDestinoEquivalente = Materia::factory()->create([
        'carrera_id' => $carreraDestino->id,
        'modulo_id' => $modDestino->id,
        'nombre' => 'Matemática I',
    ]);

    $cursoOrigen = Curso::factory()->create([
        'carrera_id' => $carreraOrigen->id,
        'modulo_id' => $modOrigen->id,
        'ciclo_lectivo' => 2026,
    ]);
    $claseOrigen = Clase::factory()->create([
        'curso_id' => $cursoOrigen->id,
        'materia_id' => $matOrigenCursando->id,
    ]);

    $alumno = Alumno::factory()->create();
    AlumnoCarrera::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carreraOrigen->id,
        'plan_estudio_id' => $planOrigen->id,
        'cohorte' => 2026,
        'estado' => 'activo',
    ]);

    $cursadaActiva = Cursada::query()->create([
        'alumno_id' => $alumno->id,
        'clase_id' => $claseOrigen->id,
        'ciclo_lectivo' => 2026,
        'modalidad' => 'regular',
        'estado' => 'cursando',
        'tipo_inscripcion' => 'normal',
    ]);

    /** @var GuardarRegistroHistoriaAcademicaAction $guardarHistoria */
    $guardarHistoria = app(GuardarRegistroHistoriaAcademicaAction::class);
    $analiticoOrigen = $guardarHistoria->handle(
        alumno: $alumno,
        materia: $matOrigenAprobada,
        condicionFinal: 'Examen Final',
        notaFinal: 8.5,
        fechaNotaFinal: '2026-07-10',
        actorId: $preceptor->id,
    );

    /** @var CambiarCarreraAlumnoAction $cambiarAction */
    $cambiarAction = app(CambiarCarreraAlumnoAction::class);

    // Rechaza si el plan destino no pertenece a carreraDestino
    expect(fn () => $cambiarAction->handle(
        alumno: $alumno,
        carreraOrigen: $carreraOrigen,
        carreraDestino: $carreraDestino,
        planDestino: $planOrigen,
        motivo: 'Inconsistente',
        actor: $preceptor,
    ))->toThrow(ValidationException::class);

    $cambio = $cambiarAction->handle(
        alumno: $alumno,
        carreraOrigen: $carreraOrigen,
        carreraDestino: $carreraDestino,
        planDestino: $planDestino,
        motivo: 'Pase vocacional autorizado por Dirección',
        actor: $preceptor,
        ip: '127.0.0.1',
        materiasEquivalentesDestinoIds: [$matDestinoEquivalente->id],
    );

    expect($cambio)->toBeInstanceOf(AlumnoCarreraCambio::class)
        ->and($cambio->cursadas_cerradas)->toHaveCount(1)
        ->and($cambio->equivalencias_generadas)->toHaveCount(1);

    expect($cursadaActiva->fresh()->estado)->toBe('cerrada_cambio_carrera');

    // Historial analítico origen preservado intacto
    expect(Analitico::query()->find($analiticoOrigen->id))->not->toBeNull();

    // Carrera origen inactiva, carrera destino activa
    expect(
        AlumnoCarrera::query()
            ->where('alumno_id', $alumno->id)
            ->where('carrera_id', $carreraOrigen->id)
            ->value('estado'),
    )->toBe('inactivo');

    expect(
        AlumnoCarrera::query()
            ->where('alumno_id', $alumno->id)
            ->where('carrera_id', $carreraDestino->id)
            ->where('plan_estudio_id', $planDestino->id)
            ->value('estado'),
    )->toBe('activo');

    // Equivalencia generada en analiticos destino heredando nota 8.50
    $equivalencia = Analitico::query()
        ->where('alumno_id', $alumno->id)
        ->where('materia_id', $matDestinoEquivalente->id)
        ->first();

    expect($equivalencia)->not->toBeNull()
        ->and($equivalencia->condicion_final)->toBe('Equivalencia')
        ->and((float) $equivalencia->nota_final)->toBe(8.5);

    expect(
        AuditLog::query()
            ->where('accion', 'cambio_carrera_alumno')
            ->where('entidad_id', $alumno->id)
            ->exists(),
    )->toBeTrue();
});
