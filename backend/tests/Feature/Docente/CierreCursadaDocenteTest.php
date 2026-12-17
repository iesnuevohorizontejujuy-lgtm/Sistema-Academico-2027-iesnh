<?php

use App\Actions\Academico\RectificarCursadaAction;
use App\Enums\RegimenAprobacion;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\Analitico;
use App\Models\AuditLog;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\ConfiguracionAcademica;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Materia;
use App\Models\NotaAuditoria;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

function crearDocenteConUsuario(): array
{
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(BackendRoleAssignments::ROLE_DOCENTE);
    $docente = Docente::factory()->create(['user_id' => $user->id]);

    return [$user, $docente];
}

it('protege rutas docentes contra acceso cruzado de otro docente (403) y rol alumno', function (): void {
    [$userDocenteA, $docenteA] = crearDocenteConUsuario();
    [$userDocenteB, $docenteB] = crearDocenteConUsuario();

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);
    $curso = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'ciclo_lectivo' => 2026]);
    $claseB = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $materia->id, 'docente_id' => $docenteB->id]);

    Sanctum::actingAs($userDocenteA);
    $this->getJson('/api/docente/perfil')->assertOk()->assertJsonPath('id', $docenteA->id);
    $this->putJson('/api/docente/perfil', ['telefono' => '3884000111'])->assertOk();
    $this->getJson("/api/docente/curso/{$claseB->id}")->assertForbidden();
    $this->postJson("/api/docente/curso/{$claseB->id}/notas-finales", [
        'registros' => [['cursada_id' => 999, 'estado' => 'ausente']],
    ])->assertForbidden();

    $userAlumno = User::factory()->create(['must_change_password' => false]);
    $userAlumno->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    Alumno::factory()->create(['user_id' => $userAlumno->id]);

    Sanctum::actingAs($userAlumno);
    $this->getJson('/api/docente/mis-cursos')->assertForbidden();
});

it('valida matriz de regimen_aprobacion, consolida promocionados en analiticos y bloquea tras cierre', function (): void {
    $this->travelTo(now()->setDate(2026, 11, 10));

    ConfiguracionAcademica::query()->create([
        'clave' => 'anios_vigencia_regularidad',
        'valor' => ['value' => 2],
    ]);

    [$userDocente, $docente] = crearDocenteConUsuario();
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $curso = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'ciclo_lectivo' => 2026]);

    $matExamenFinal = Materia::factory()->create([
        'carrera_id' => $carrera->id,
        'modulo_id' => $mod1->id,
        'regimen_aprobacion' => RegimenAprobacion::ExamenFinal,
    ]);
    $matPromocional = Materia::factory()->create([
        'carrera_id' => $carrera->id,
        'modulo_id' => $mod1->id,
        'regimen_aprobacion' => RegimenAprobacion::Promocional,
    ]);
    $matMixta = Materia::factory()->create([
        'carrera_id' => $carrera->id,
        'modulo_id' => $mod1->id,
        'regimen_aprobacion' => RegimenAprobacion::PromocionExamenFinal,
    ]);

    $claseEf = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $matExamenFinal->id, 'docente_id' => $docente->id]);
    $claseProm = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $matPromocional->id, 'docente_id' => $docente->id]);
    $claseMixta = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $matMixta->id, 'docente_id' => $docente->id]);

    $alumno1 = Alumno::factory()->create();
    $alumno2 = Alumno::factory()->create();
    AlumnoCarrera::query()->create(['alumno_id' => $alumno1->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2026]);
    AlumnoCarrera::query()->create(['alumno_id' => $alumno2->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2026]);

    $cursadaEf = Cursada::query()->create(['alumno_id' => $alumno1->id, 'clase_id' => $claseEf->id, 'ciclo_lectivo' => 2026, 'estado' => 'cursando']);
    $cursadaProm = Cursada::query()->create(['alumno_id' => $alumno1->id, 'clase_id' => $claseProm->id, 'ciclo_lectivo' => 2026, 'estado' => 'cursando']);
    $cursadaMixta1 = Cursada::query()->create(['alumno_id' => $alumno1->id, 'clase_id' => $claseMixta->id, 'ciclo_lectivo' => 2026, 'estado' => 'cursando']);
    $cursadaMixta2 = Cursada::query()->create(['alumno_id' => $alumno2->id, 'clase_id' => $claseMixta->id, 'ciclo_lectivo' => 2026, 'estado' => 'cursando']);

    Sanctum::actingAs($userDocente);

    $this->postJson("/api/docente/curso/{$claseEf->id}/notas-finales", [
        'registros' => [['cursada_id' => $cursadaEf->id, 'estado' => 'promocionado', 'nota_final' => 9]],
    ])->assertUnprocessable();

    $this->postJson("/api/docente/curso/{$claseProm->id}/notas-finales", [
        'registros' => [['cursada_id' => $cursadaProm->id, 'estado' => 'regularizado', 'nota_final' => 6]],
    ])->assertUnprocessable();

    $this->postJson("/api/docente/curso/{$claseMixta->id}/notas-finales", [
        'registros' => [['cursada_id' => $cursadaMixta1->id, 'estado' => 'equivalencia', 'nota_final' => 8]],
    ])->assertUnprocessable();

    $this->postJson("/api/docente/curso/{$claseMixta->id}/notas-finales", [
        'cerrar_planilla' => true,
        'registros' => [
            ['cursada_id' => $cursadaMixta1->id, 'estado' => 'promocionado', 'nota_final' => 8.5],
            ['cursada_id' => $cursadaMixta2->id, 'estado' => 'regularizado', 'nota_final' => 5.5],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('planilla_cerrada', true)
        ->assertJsonPath('actualizadas', 2);

    $analitico1 = Analitico::query()->where('alumno_id', $alumno1->id)->where('materia_id', $matMixta->id)->firstOrFail();
    expect($analitico1->condicion_final)->toBe('Promocion');
    expect((float) $analitico1->nota_final)->toBe(8.5);

    expect($cursadaMixta2->fresh()->vencimiento_regularidad?->toDateString())->toBe('2028-11-10');
    expect(NotaAuditoria::query()->where('alumno_id', $alumno1->id)->where('materia_id', $matMixta->id)->count())->toBeGreaterThanOrEqual(2);

    $this->postJson("/api/docente/curso/{$claseMixta->id}/notas-finales", [
        'registros' => [['cursada_id' => $cursadaMixta2->id, 'estado' => 'libre', 'nota_final' => 2]],
    ])->assertUnprocessable();

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    app(RectificarCursadaAction::class)->handle(
        cursada: $cursadaMixta2->fresh(),
        nuevoEstado: 'promocionado',
        nuevaNota: 7.0,
        actor: $preceptor,
        motivo: 'Error de carga en planilla',
    );

    expect($cursadaMixta2->fresh()->estado)->toBe('promocionado');
    expect(AuditLog::query()->where('accion', 'rectificacion_cursada')->where('entidad_id', $cursadaMixta2->id)->exists())->toBeTrue();
});

it('bloquea carga de nota en Práctica Profesional si practica_profesional_pagada es false', function (): void {
    [$userDocente, $docente] = crearDocenteConUsuario();
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod2 = $plan->modulos()->where('orden', 2)->firstOrFail();

    $practica = Materia::factory()->create([
        'carrera_id' => $carrera->id,
        'modulo_id' => $mod2->id,
        'regimen_aprobacion' => RegimenAprobacion::Promocional,
        'es_practica_profesional' => true,
    ]);
    $curso = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod2->id, 'ciclo_lectivo' => 2026]);
    $clase = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $practica->id, 'docente_id' => $docente->id]);

    $alumno = Alumno::factory()->create();
    AlumnoCarrera::query()->create(['alumno_id' => $alumno->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2025]);
    $inscripcion = AlumnoCurso::query()->create([
        'alumno_id' => $alumno->id,
        'curso_id' => $curso->id,
        'ciclo_lectivo' => 2026,
        'matricula_pagada' => true,
        'practica_profesional_pagada' => false,
    ]);
    $cursada = Cursada::query()->create(['alumno_id' => $alumno->id, 'clase_id' => $clase->id, 'ciclo_lectivo' => 2026, 'estado' => 'cursando']);

    Sanctum::actingAs($userDocente);

    $this->getJson("/api/docente/curso/{$clase->id}")
        ->assertOk()
        ->assertJsonPath('nomina.0.habilitado_calificar_practica', false);

    $this->postJson("/api/docente/curso/{$clase->id}/notas-finales", [
        'registros' => [['cursada_id' => $cursada->id, 'estado' => 'promocionado', 'nota_final' => 9]],
    ])->assertUnprocessable();

    $inscripcion->update(['practica_profesional_pagada' => true]);

    $this->postJson("/api/docente/curso/{$clase->id}/notas-finales", [
        'cerrar_planilla' => true,
        'registros' => [['cursada_id' => $cursada->id, 'estado' => 'promocionado', 'nota_final' => 9]],
    ])->assertOk();

    expect(Analitico::query()->where('alumno_id', $alumno->id)->where('materia_id', $practica->id)->firstOrFail()->condicion_final)->toBe('Promocion');
});
