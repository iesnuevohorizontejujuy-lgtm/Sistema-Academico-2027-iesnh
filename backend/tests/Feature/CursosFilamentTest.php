<?php

use App\Filament\Resources\Alumnos\Pages\EditAlumno;
use App\Filament\Resources\Alumnos\RelationManagers\AlumnoCursosRelationManager;
use App\Filament\Resources\Cursos\Pages\EditCurso;
use App\Filament\Resources\Cursos\Pages\ListCursos;
use App\Filament\Resources\Cursos\RelationManagers\AlumnosInscriptosRelationManager;
use App\Models\Alumno;
use App\Models\Curso;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('muestra únicamente la nómina del curso y sus pagos importados', function (): void {
    $this->seed(BackendAccessSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN);
    $this->actingAs($admin);

    [$curso, $otroCurso] = Curso::factory()->count(2)->create()->all();
    $inscripcion = $curso->alumnoCursos()->create([
        'alumno_id' => Alumno::factory()->create()->id,
        'ciclo_lectivo' => $curso->ciclo_lectivo,
        'matricula_pagada' => true,
        'cuotas_odij' => [10 => true, 2 => false, 1 => true],
    ]);
    $otraInscripcion = $otroCurso->alumnoCursos()->create([
        'alumno_id' => Alumno::factory()->create()->id,
        'ciclo_lectivo' => $otroCurso->ciclo_lectivo,
    ]);

    Livewire::test(ListCursos::class)
        ->assertTableColumnStateSet('alumno_cursos_count', 1, $curso);

    Livewire::test(EditCurso::class, ['record' => $curso->getRouteKey()])
        ->assertSee('Alumnos inscriptos');

    $tabla = Livewire::test(AlumnosInscriptosRelationManager::class, [
        'ownerRecord' => $curso,
        'pageClass' => EditCurso::class,
    ])
        ->assertCanSeeTableRecords([$inscripcion])
        ->assertCanNotSeeTableRecords([$otraInscripcion])
        ->assertSee('Pagada')
        ->assertSee('2 de 3')
        ->mountAction(TestAction::make('verPagosInscripcion')->table($inscripcion))
        ->assertActionMounted(TestAction::make('verPagosInscripcion')->table($inscripcion))
        ->assertDispatched('sync-action-modals');

    $accion = $tabla->instance()->getMountedAction();
    $contenido = strip_tags($accion->getModalContent()->render());

    expect($accion->getModalHeading())->toBe('Pagos de la inscripción');
    expect($contenido)
        ->toMatch('/Matrícula\s+Pagada\s+Práctica profesionalizante\s+Sin pago registrado/')
        ->toMatch('/Cuota 1\s+· Marzo\s+Pagada\s+Cuota 2\s+· Abril\s+Sin pago registrado\s+Cuota 10\s+· Diciembre\s+Pagada/');

    $this->actingAs(User::factory()->create()->givePermissionTo('cursos.view'));

    expect(AlumnosInscriptosRelationManager::canViewForRecord($curso, EditCurso::class))->toBeFalse();
});

it('muestra en la ficha del alumno únicamente sus inscripciones a cursos', function (): void {
    $this->seed(BackendAccessSeeder::class);
    $preceptor = User::factory()->create()->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    [$alumno, $otroAlumno] = Alumno::factory()->count(2)->create()->all();
    $curso = Curso::factory()->create(['nombre' => 'División de prueba']);
    $inscripcion = $curso->alumnoCursos()->create([
        'alumno_id' => $alumno->id,
        'ciclo_lectivo' => $curso->ciclo_lectivo,
    ]);
    $otraInscripcion = $curso->alumnoCursos()->create([
        'alumno_id' => $otroAlumno->id,
        'ciclo_lectivo' => $curso->ciclo_lectivo,
    ]);

    Livewire::test(EditAlumno::class, ['record' => $alumno->getRouteKey()])
        ->assertSee('Cursos inscriptos');

    $propiedades = ['ownerRecord' => $alumno, 'pageClass' => EditAlumno::class];

    $tabla = Livewire::test(AlumnoCursosRelationManager::class, $propiedades)
        ->assertCanSeeTableRecords([$inscripcion])
        ->assertCanNotSeeTableRecords([$otraInscripcion])
        ->assertSee('División de prueba')
        ->mountAction(TestAction::make('verPagosInscripcion')->table($inscripcion))
        ->assertActionMounted(TestAction::make('verPagosInscripcion')->table($inscripcion))
        ->assertDispatched('sync-action-modals');

    expect($tabla->instance()->getMountedAction()->getModalContent()->render())
        ->toContain('Sin datos de cuotas para esta inscripción.');

    $this->actingAs(User::factory()->create()->givePermissionTo('alumnos.view'));

    Livewire::test(AlumnoCursosRelationManager::class, $propiedades)->assertForbidden();
});
