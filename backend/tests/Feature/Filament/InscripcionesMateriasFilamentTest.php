<?php

use App\Filament\Resources\OrdenInscripcionMaterias\Pages\ListOrdenInscripcionMaterias;
use App\Filament\Resources\PeriodoInscripcionMaterias\Pages\CreatePeriodoInscripcionMateria;
use App\Filament\Resources\PeriodoInscripcionMaterias\Pages\ListPeriodoInscripcionMaterias;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AuditLog;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Materia;
use App\Models\OrdenInscripcionMateria;
use App\Models\PeriodoInscripcionMateria;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

it('permite a preceptor crear períodos, bloquea borrado con órdenes y ejecuta alta administrativa', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    Livewire::test(ListPeriodoInscripcionMaterias::class)->assertOk();

    Livewire::test(CreatePeriodoInscripcionMateria::class)
        ->fillForm([
            'nombre' => 'Período 2027',
            'ciclo_lectivo' => 2027,
            'fecha_inicio' => '2026-11-01 00:00:00',
            'fecha_fin' => '2026-12-20 23:59:59',
            'modo_cobro' => 'fijo_periodo',
            'monto' => 10000,
            'exime_si_matricula_externa' => false,
            'activo' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $periodo = PeriodoInscripcionMateria::query()->where('ciclo_lectivo', 2027)->firstOrFail();
    expect($preceptor->can('delete', $periodo))->toBeTrue();

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);
    $curso = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'ciclo_lectivo' => 2027]);
    $clase = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $materia->id]);

    $alumno = Alumno::factory()->create();
    AlumnoCarrera::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'cohorte' => 2027,
        'estado' => 'activo',
    ]);

    Livewire::test(ListOrdenInscripcionMaterias::class)
        ->assertOk()
        ->callAction('altaAdministrativa', [
            'alumno_id' => $alumno->id,
            'carrera_id' => $carrera->id,
            'periodo_inscripcion_id' => $periodo->id,
            'clase_ids' => [$clase->id],
            'motivo' => 'Beca institucional aprobada',
        ])
        ->assertHasNoActionErrors();

    $orden = OrdenInscripcionMateria::query()->whereBelongsTo($alumno)->firstOrFail();
    expect($orden->status)->toBe('approved');
    expect($orden->alta_administrativa_por_id)->toBe($preceptor->id);
    expect(Cursada::query()->whereBelongsTo($alumno)->where('clase_id', $clase->id)->exists())->toBeTrue();
    expect(AuditLog::query()->where('accion', 'alta_administrativa_inscripcion_materias')->where('entidad_id', $orden->id)->exists())->toBeTrue();
    expect($preceptor->can('delete', $periodo->fresh()))->toBeFalse();
});

it('bloquea acceso de alumno al recurso Filament de períodos de inscripción', function (): void {
    $alumnoUser = User::factory()->create();
    $alumnoUser->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $this->actingAs($alumnoUser);

    Livewire::test(ListPeriodoInscripcionMaterias::class)->assertForbidden();
});
