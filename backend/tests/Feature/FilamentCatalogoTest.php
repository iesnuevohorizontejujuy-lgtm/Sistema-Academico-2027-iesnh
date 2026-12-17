<?php

use App\Enums\RegimenAprobacion;
use App\Enums\RegimenMateria;
use App\Enums\Turno;
use App\Filament\Resources\Carreras\Pages\CreateCarrera;
use App\Filament\Resources\Carreras\Pages\EditCarrera;
use App\Filament\Resources\Carreras\Pages\ListCarreras;
use App\Filament\Resources\Cursos\Pages\CreateCurso;
use App\Filament\Resources\Cursos\Pages\ListCursos;
use App\Filament\Resources\Materias\Pages\CreateMateria;
use App\Filament\Resources\Materias\Pages\EditMateria;
use App\Filament\Resources\Materias\Pages\ListMaterias;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Alumno;
use App\Models\AlumnoCurso;
use App\Models\Carrera;
use App\Models\Curso;
use App\Models\Materia;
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

it('permite a superadmin gestionar Carreras, Materias, Cursos y Usuarios en Filament v5', function (): void {
    $superadmin = User::query()->where('userName', 'superadmin')->firstOrFail();
    $this->actingAs($superadmin);

    Livewire::test(ListCarreras::class)
        ->assertOk()
        ->assertCanSeeTableRecords(Carrera::query()->limit(5)->get());

    Livewire::test(CreateCarrera::class)
        ->fillForm([
            'odij_id' => 999,
            'nombre' => 'TEC. SUP. DE PRUEBA',
            'resolucion' => 'RES-999',
            'activa' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $carreraSoftware = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $modulo1 = $carreraSoftware->planesEstudio()->firstOrFail()->modulos()->where('orden', 1)->firstOrFail();

    Livewire::test(ListMaterias::class)->assertOk();

    Livewire::test(CreateMateria::class)
        ->fillForm([
            'carrera_id' => $carreraSoftware->id,
            'modulo_id' => $modulo1->id,
            'nombre' => 'Programación I',
            'codigo' => 'PROG-1',
            'anio' => 1,
            'orden' => 1,
            'regimen' => RegimenMateria::Anual->value,
            'regimen_aprobacion' => RegimenAprobacion::PromocionExamenFinal->value,
            'es_practica_profesional' => false,
            'activa' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Materia::query()->where('nombre', 'Programación I')->exists())->toBeTrue();

    Livewire::test(CreateCurso::class)
        ->fillForm([
            'carrera_id' => $carreraSoftware->id,
            'modulo_id' => $modulo1->id,
            'ciclo_lectivo' => 2027,
            'nombre' => '1º División',
            'turno' => Turno::Tarde->value,
            'estado' => 'activo',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Curso::query()->where('ciclo_lectivo', 2027)->exists())->toBeTrue();

    Livewire::test(ListUsers::class)->assertOk();

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Preceptor Test',
            'userName' => '30111222',
            'email' => 'preceptor@iesnh.edu.ar',
            'password' => 'Preceptor2027!',
            'roles' => [BackendRoleAssignments::ROLE_PRECEPTOR],
            'must_change_password' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $nuevo = User::query()->where('userName', '30111222')->firstOrFail();
    expect($nuevo->hasRole(BackendRoleAssignments::ROLE_PRECEPTOR))->toBeTrue();
});

it('permite a preceptor operar cursos y ver catálogo, pero bloquea edición de catálogo y gestión de usuarios', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $modulo1 = $carrera->planesEstudio()->firstOrFail()->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create([
        'carrera_id' => $carrera->id,
        'modulo_id' => $modulo1->id,
    ]);

    Livewire::test(ListCarreras::class)->assertOk();
    Livewire::test(CreateCarrera::class)->assertForbidden();
    Livewire::test(EditCarrera::class, ['record' => $carrera->id])->assertForbidden();

    Livewire::test(ListMaterias::class)->assertOk();
    Livewire::test(CreateMateria::class)->assertForbidden();
    Livewire::test(EditMateria::class, ['record' => $materia->id])->assertForbidden();

    Livewire::test(ListCursos::class)->assertOk();
    Livewire::test(CreateCurso::class)
        ->fillForm([
            'carrera_id' => $carrera->id,
            'modulo_id' => $modulo1->id,
            'ciclo_lectivo' => 2027,
            'nombre' => '2º División',
            'turno' => Turno::Noche->value,
            'estado' => 'activo',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(ListUsers::class)->assertForbidden();
    Livewire::test(CreateUser::class)->assertForbidden();
});

it('bloquea el borrado físico de un curso con inscripciones activas y deniega panel a alumno/docente', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $modulo1 = $carrera->planesEstudio()->firstOrFail()->modulos()->where('orden', 1)->firstOrFail();
    $curso = Curso::factory()->create([
        'carrera_id' => $carrera->id,
        'modulo_id' => $modulo1->id,
    ]);

    expect($preceptor->can('delete', $curso))->toBeTrue();

    $alumno = Alumno::factory()->create();
    AlumnoCurso::query()->create([
        'alumno_id' => $alumno->id,
        'curso_id' => $curso->id,
        'ciclo_lectivo' => $curso->ciclo_lectivo,
        'matricula_pagada' => true,
    ]);

    expect($preceptor->can('delete', $curso->fresh()))->toBeFalse();

    $alumnoUser = User::factory()->create();
    $alumnoUser->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $this->actingAs($alumnoUser)->get('/admin')->assertForbidden();

    $docenteUser = User::factory()->create();
    $docenteUser->assignRole(BackendRoleAssignments::ROLE_DOCENTE);
    $this->actingAs($docenteUser)->get('/admin')->assertForbidden();
});
