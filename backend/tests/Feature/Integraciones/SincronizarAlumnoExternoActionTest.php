<?php

use App\Actions\Integraciones\SincronizarAlumnoExternoAction;
use App\Enums\Turno;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\Carrera;
use App\Models\Modulo;
use App\Models\OdijCarreraEquivalencia;
use App\Models\PlanEstudio;
use App\Models\User;
use App\Support\AsocodijNombreNormalizer;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

it('sincroniza alumno con doble carrera en contraturno y promoción 2025 a 2026 con matrícula', function (): void {
    $payload = [
        'id' => 17341,
        'dni' => '46255825',
        'nombre_completo' => 'ARIAS, MAXIMO ALEJANDRO',
        'email' => null,
        'inscripciones' => [
            [
                'id' => 35948,
                'nro_ficha' => 3398,
                'periodo' => '2025',
                'fecha' => '2025-02-14',
                'estado' => 'activo',
                'curso' => '1º AÑO',
                'division' => '1º DIVISIÓN',
                'carrera' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE',
                'turno' => 'TARDE',
                'matricula' => true,
                'practica_profesional' => true,
                'cuotas' => ['1' => true, '9' => false],
            ],
            [
                'id' => 35949,
                'nro_ficha' => 3399,
                'periodo' => '2025',
                'fecha' => '2025-02-14',
                'estado' => 'activo',
                'curso' => '1º AÑO',
                'division' => '1º DIVISIÓN',
                'carrera' => 'TEC. SUP. EN PREPARACIÓN FÍSICA',
                'turno' => 'MAÑANA',
                'matricula' => true,
                'practica_profesional' => true,
                'cuotas' => ['1' => true, '10' => true],
            ],
            [
                'id' => 44480,
                'nro_ficha' => 6442,
                'periodo' => '2026',
                'fecha' => '2026-03-15',
                'estado' => 'activo',
                'curso' => '2º AÑO',
                'division' => '1º DIVISIÓN',
                'carrera' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE',
                'turno' => 'TARDE',
                'matricula' => true,
                'practica_profesional' => false,
                'cuotas' => ['1' => false],
            ],
            [
                'id' => 44481,
                'nro_ficha' => 6443,
                'periodo' => '2026',
                'fecha' => '2026-03-15',
                'estado' => 'activo',
                'curso' => '2º AÑO',
                'division' => '1º DIVISIÓN',
                'carrera' => 'TEC. SUP. EN PREPARACIÓN FÍSICA',
                'turno' => 'MAÑANA',
                'matricula' => false,
                'practica_profesional' => false,
                'cuotas' => ['1' => false],
            ],
        ],
    ];

    $action = app(SincronizarAlumnoExternoAction::class);
    $result = $action->handle($payload);

    expect($result['status'])->toBe('creado');
    expect($result['user_created'])->toBeTrue();
    expect($result['inscripciones_procesadas'])->toBe(4);
    expect($result['inscripciones_omitidas'])->toBe(0);

    $user = User::query()->where('userName', '46255825')->firstOrFail();
    expect($user->email)->toBe('46255825@alumnos.iesnh.local');
    expect($user->must_change_password)->toBeTrue();
    expect($user->hasRole(BackendRoleAssignments::ROLE_ALUMNO))->toBeTrue();
    expect(Hash::check('46255825', $user->password))->toBeTrue();

    $alumno = Alumno::query()->where('dni', '46255825')->firstOrFail();
    expect($alumno->apellido)->toBe('Arias');
    expect($alumno->nombre)->toBe('Maximo Alejandro');
    expect($alumno->alumnoCarreras()->count())->toBe(2);
    expect($alumno->alumnoCursos()->count())->toBe(4);

    $curso2026Sw = AlumnoCurso::query()->where('odij_inscripcion_id', 44480)->firstOrFail();
    expect($curso2026Sw->matricula_pagada)->toBeTrue();
    expect($curso2026Sw->practica_profesional_pagada)->toBeFalse();
    expect($curso2026Sw->curso->turno)->toBe(Turno::Tarde);
    expect($curso2026Sw->curso->modulo->orden)->toBe(2);

    $curso2026Pf = AlumnoCurso::query()->where('odij_inscripcion_id', 44481)->firstOrFail();
    expect($curso2026Pf->matricula_pagada)->toBeFalse();
    expect($curso2026Pf->estaHabilitadoParaCursar())->toBeFalse();
});

it('protege password, email real, cohorte, plan y estado egresado en re-sincronizaciones', function (): void {
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $planOriginal = $carrera->planesEstudio()->firstOrFail();

    $planNuevo = PlanEstudio::query()->create([
        'carrera_id' => $carrera->id,
        'nombre' => 'Plan Nuevo 2026',
        'cohorte_desde' => 2026,
        'activo' => true,
    ]);
    Modulo::query()->create(['plan_estudio_id' => $planNuevo->id, 'nombre' => '1° Año', 'orden' => 1]);
    Modulo::query()->create(['plan_estudio_id' => $planNuevo->id, 'nombre' => '2° Año', 'orden' => 2]);

    $user = User::factory()->create([
        'userName' => '37304881',
        'email' => 'elio.real@iesnh.edu.ar',
        'password' => Hash::make('MiClavePrivada2027!'),
        'must_change_password' => false,
    ]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

    $alumno = Alumno::factory()->create([
        'user_id' => $user->id,
        'dni' => '37304881',
        'email' => 'elio.real@iesnh.edu.ar',
        'estado' => 'egresado',
    ]);

    AlumnoCarrera::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $planOriginal->id,
        'cohorte' => 2025,
        'estado' => 'activo',
    ]);

    User::factory()->create(['email' => 'colision@iesnh.edu.ar']);

    $action = app(SincronizarAlumnoExternoAction::class);
    $action->handle([
        'id' => 21437,
        'dni' => '37304881',
        'nombre_completo' => 'SANCHEZ, ELIO',
        'email' => null,
        'inscripciones' => [
            [
                'id' => 46722,
                'periodo' => '2026',
                'curso' => '2º AÑO',
                'division' => '1º DIVISIÓN',
                'carrera' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE',
                'turno' => 'TARDE',
                'matricula' => true,
            ],
        ],
    ]);

    $user->refresh();
    $alumno->refresh();
    $ac = AlumnoCarrera::query()->where('alumno_id', $alumno->id)->where('carrera_id', $carrera->id)->firstOrFail();

    expect($user->must_change_password)->toBeFalse();
    expect(Hash::check('MiClavePrivada2027!', $user->password))->toBeTrue();
    expect($user->email)->toBe('elio.real@iesnh.edu.ar');
    expect($alumno->email)->toBe('elio.real@iesnh.edu.ar');
    expect($alumno->estado)->toBe('egresado');
    expect($ac->plan_estudio_id)->toBe($planOriginal->id);
    expect($ac->cohorte)->toBe(2025);

    $resColision = $action->handle([
        'id' => 99999,
        'dni' => '40999888',
        'nombre_completo' => 'GOMEZ, LAURA',
        'email' => 'colision@iesnh.edu.ar',
        'inscripciones' => [
            [
                'id' => 88001,
                'periodo' => '2026',
                'curso' => '1º AÑO',
                'division' => '1º DIVISIÓN',
                'carrera' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE',
                'turno' => 'TARDE',
                'matricula' => true,
            ],
        ],
    ]);

    expect($resColision['advertencias'])->not->toBeEmpty();
    expect(User::query()->where('userName', '40999888')->firstOrFail()->email)->toBe('40999888@alumnos.iesnh.local');
});

it('resuelve carrera mediante tabla odij_carrera_equivalencias y soporta dry-run sin escribir en BD', function (): void {
    $carrera = Carrera::query()->where('odij_id', 20)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();

    OdijCarreraEquivalencia::query()->create([
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'codigo_externo' => '20',
        'nombre_externo' => 'TEC SUP HIGIENE SEGURIDAD',
        'clave_externa' => AsocodijNombreNormalizer::carrera('TEC SUP HIGIENE SEGURIDAD'),
        'periodo_desde' => 2025,
        'periodo_hasta' => 2027,
        'activa' => true,
    ]);

    $action = app(SincronizarAlumnoExternoAction::class);

    $dry = $action->handle([
        'id' => 70001,
        'dni' => '42111222',
        'nombre_completo' => 'LOPEZ, ANA',
        'inscripciones' => [
            [
                'id' => 91001,
                'periodo' => '2026',
                'curso' => '3º AÑO',
                'division' => '1º DIVISIÓN',
                'carrera' => 'TEC. SUP. HIGIENE SEGURIDAD',
                'turno' => 'NOCHE',
                'matricula' => true,
            ],
        ],
    ], dryRun: true);

    expect($dry['status'])->toBe('creado');
    expect($dry['inscripciones_procesadas'])->toBe(1);
    expect(Alumno::query()->where('dni', '42111222')->exists())->toBeFalse();
});
