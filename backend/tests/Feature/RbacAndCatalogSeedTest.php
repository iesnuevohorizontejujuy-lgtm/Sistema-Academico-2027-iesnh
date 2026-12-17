<?php

use App\Enums\Turno;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\Carrera;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Modulo;
use App\Models\PlanEstudio;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Database\Seeders\ConfiguracionAcademicaSeeder;
use Database\Seeders\TiposTramiteSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

it('siembra exactamente los 4 roles y el superadmin inicial', function (): void {
    $this->seed(BackendAccessSeeder::class);

    $roles = Role::query()->orderBy('name')->pluck('name')->all();

    expect($roles)->toBe([
        'alumno',
        'docente',
        'preceptor',
        'superadmin',
    ]);

    $superadmin = User::query()->where('userName', 'superadmin')->first();
    expect($superadmin)->not->toBeNull();
    expect($superadmin->hasRole('superadmin'))->toBeTrue();
    expect($superadmin->must_change_password)->toBeFalse();
});

it('siembra las 19 carreras ODIJ de forma idempotente con plan y 3 módulos por carrera', function (): void {
    $this->seed([
        CarrerasOdijSeeder::class,
        TiposTramiteSeeder::class,
        ConfiguracionAcademicaSeeder::class,
    ]);
    $this->seed(CarrerasOdijSeeder::class);

    expect(Carrera::query()->count())->toBe(19);
    expect(PlanEstudio::query()->count())->toBe(19);
    expect(Modulo::query()->count())->toBe(57);

    $lab = Carrera::query()->where('odij_id', 44)->firstOrFail();
    expect($lab->nombre)->toBe('TEC. SUP. EN LABORATORIO DE ANÁLISIS CLÍNICOS');

    $software = Carrera::query()->where('odij_id', 23)->firstOrFail();
    expect($software->nombre)->toBe('TEC. SUP. EN DESARROLLO DE SOFTWARE');
    expect($software->planesEstudio()->firstOrFail()->modulos()->pluck('orden')->all())->toBe([1, 2, 3]);
});

it('restringe el acceso al panel Filament solo a superadmin y preceptor', function (): void {
    $this->seed(BackendAccessSeeder::class);
    $panel = Filament::getPanel('admin');

    $superadmin = User::factory()->create();
    $superadmin->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN);

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $docente = User::factory()->create();
    $docente->assignRole(BackendRoleAssignments::ROLE_DOCENTE);

    $alumno = User::factory()->create();
    $alumno->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

    expect($superadmin->canAccessPanel($panel))->toBeTrue();
    expect($preceptor->canAccessPanel($panel))->toBeTrue();
    expect($docente->canAccessPanel($panel))->toBeFalse();
    expect($alumno->canAccessPanel($panel))->toBeFalse();
});

it('aplica reglas anti-escalamiento en BackendRoleAssignments', function (): void {
    $this->seed(BackendAccessSeeder::class);

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $superadmin = User::factory()->create();
    $superadmin->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN);

    expect(BackendRoleAssignments::canManageUser($preceptor))->toBeFalse();
    expect(BackendRoleAssignments::assignableRolesFor($preceptor))->toBe([]);

    expect(fn () => BackendRoleAssignments::assertCanAssignRoles($preceptor, ['preceptor']))
        ->toThrow(AuthorizationException::class);

    expect(fn () => BackendRoleAssignments::assertCanAssignRoles($superadmin, ['preceptor'], $superadmin))
        ->toThrow(AuthorizationException::class);
});

it('aisla las rutas API de alumno y docente mediante middlewares', function (): void {
    $this->seed(BackendAccessSeeder::class);

    $userAlumno = User::factory()->create(['must_change_password' => false]);
    $userAlumno->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    Alumno::factory()->create(['user_id' => $userAlumno->id]);

    $userDocente = User::factory()->create(['must_change_password' => false]);
    $userDocente->assignRole(BackendRoleAssignments::ROLE_DOCENTE);
    Docente::factory()->create(['user_id' => $userDocente->id]);

    Sanctum::actingAs($userAlumno);
    $this->getJson('/api/alumno/ping')->assertOk()->assertJsonPath('role', 'alumno');
    $this->getJson('/api/docente/ping')->assertForbidden();

    Sanctum::actingAs($userDocente);
    $this->getJson('/api/docente/ping')->assertOk()->assertJsonPath('role', 'docente');
    $this->getJson('/api/alumno/ping')->assertForbidden();
});

it('soporta doble carrera en contraturno e historial de promoción por matrícula ODIJ', function (): void {
    $this->seed(CarrerasOdijSeeder::class);

    $software = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $prepFisica = Carrera::query()->where('odij_id', 95)->firstOrFail();

    $planSoftware = $software->planesEstudio()->firstOrFail();
    $planPrepFisica = $prepFisica->planesEstudio()->firstOrFail();

    $alumno = Alumno::factory()->create(['dni' => '46255825']);

    $acSoftware = AlumnoCarrera::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $software->id,
        'plan_estudio_id' => $planSoftware->id,
        'cohorte' => 2025,
        'estado' => 'activo',
        'origen_alta' => 'api_odij',
    ]);

    $acPrepFisica = AlumnoCarrera::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $prepFisica->id,
        'plan_estudio_id' => $planPrepFisica->id,
        'cohorte' => 2025,
        'estado' => 'activo',
        'origen_alta' => 'api_odij',
    ]);

    $cursoSw1 = Curso::query()->create([
        'carrera_id' => $software->id,
        'modulo_id' => $planSoftware->modulos()->where('orden', 1)->firstOrFail()->id,
        'ciclo_lectivo' => 2025,
        'nombre' => '1º División',
        'turno' => Turno::Tarde,
        'estado' => 'finalizado',
    ]);

    $cursoSw2 = Curso::query()->create([
        'carrera_id' => $software->id,
        'modulo_id' => $planSoftware->modulos()->where('orden', 2)->firstOrFail()->id,
        'ciclo_lectivo' => 2026,
        'nombre' => '1º División',
        'turno' => Turno::Tarde,
        'estado' => 'activo',
    ]);

    $cursoPf1 = Curso::query()->create([
        'carrera_id' => $prepFisica->id,
        'modulo_id' => $planPrepFisica->modulos()->where('orden', 1)->firstOrFail()->id,
        'ciclo_lectivo' => 2025,
        'nombre' => '1º División',
        'turno' => Turno::Manana,
        'estado' => 'finalizado',
    ]);

    AlumnoCurso::query()->create([
        'alumno_id' => $alumno->id,
        'alumno_carrera_id' => $acSoftware->id,
        'curso_id' => $cursoSw1->id,
        'ciclo_lectivo' => 2025,
        'odij_inscripcion_id' => 35948,
        'nro_ficha' => 3398,
        'matricula_pagada' => true,
        'practica_profesional_pagada' => true,
        'cuotas_odij' => ['1' => true, '9' => false],
    ]);

    $inscripcion2026SinMatricula = AlumnoCurso::query()->create([
        'alumno_id' => $alumno->id,
        'alumno_carrera_id' => $acSoftware->id,
        'curso_id' => $cursoSw2->id,
        'ciclo_lectivo' => 2026,
        'odij_inscripcion_id' => 44480,
        'nro_ficha' => 6442,
        'matricula_pagada' => false,
        'practica_profesional_pagada' => false,
        'cuotas_odij' => ['1' => false],
    ]);

    AlumnoCurso::query()->create([
        'alumno_id' => $alumno->id,
        'alumno_carrera_id' => $acPrepFisica->id,
        'curso_id' => $cursoPf1->id,
        'ciclo_lectivo' => 2025,
        'odij_inscripcion_id' => 35949,
        'nro_ficha' => 3399,
        'matricula_pagada' => true,
        'practica_profesional_pagada' => true,
    ]);

    expect($alumno->alumnoCarreras()->where('estado', 'activo')->count())->toBe(2);
    expect($alumno->alumnoCursos()->count())->toBe(3);
    expect($inscripcion2026SinMatricula->estaHabilitadoParaCursar())->toBeFalse();

    $inscripcion2026SinMatricula->update(['matricula_pagada' => true]);
    expect($inscripcion2026SinMatricula->fresh()->estaHabilitadoParaCursar())->toBeTrue();
});
