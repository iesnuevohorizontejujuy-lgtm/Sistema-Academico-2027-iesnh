<?php

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\EstadoTramiteAcademico;
use App\Filament\Pages\ConfiguracionAcademicaPage;
use App\Filament\Resources\Alumnos\Pages\EditAlumno;
use App\Filament\Resources\Alumnos\Pages\ListAlumnos;
use App\Filament\Resources\Alumnos\RelationManagers\DocumentosRelationManager;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\Docentes\Pages\ListDocentes;
use App\Filament\Resources\TipoTramites\Pages\CreateTipoTramite;
use App\Filament\Resources\TipoTramites\Pages\ListTipoTramites;
use App\Filament\Resources\TramiteAcademicos\Pages\ListTramiteAcademicos;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AuditLog;
use App\Models\Carrera;
use App\Models\ConfiguracionAcademica;
use App\Models\Docente;
use App\Models\TipoTramite;
use App\Models\TramiteAcademico;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Database\Seeders\ConfiguracionAcademicaSeeder;
use Database\Seeders\TiposTramiteSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
        TiposTramiteSeeder::class,
        ConfiguracionAcademicaSeeder::class,
    ]);
});

it('limita y confirma el cambio de estado desde el listado de alumnos', function (string $estadoInicial, bool $activar, bool $puedeEditar, string $estadoFinal, ?string $notificacion): void {
    $usuario = User::factory()->create();
    if ($puedeEditar) {
        $usuario->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    } else {
        $usuario->givePermissionTo('alumnos.view');
    }
    $this->actingAs($usuario);
    $alumno = Alumno::factory()->create(['estado' => $estadoInicial]);

    Livewire::test(ListAlumnos::class)
        ->call('updateTableColumnState', 'esta_activo', (string) $alumno->getKey(), $activar)
        ->assertOk();

    expect($alumno->refresh()->estado)->toBe($estadoFinal);

    if ($notificacion === null) {
        Notification::assertNotNotified();
    } else {
        Notification::assertNotified($notificacion);
    }
})->with([
    'dar de baja' => ['activo', false, true, 'inactivo', 'Alumno dado de baja'],
    'reactivar' => ['inactivo', true, true, 'activo', 'Alumno reactivado'],
    'preservar egreso' => ['egresado', true, true, 'egresado', null],
    'permiso de solo lectura' => ['activo', false, false, 'activo', null],
    'conservar un estado ya guardado' => ['activo', true, true, 'activo', null],
]);

it('permite a preceptor gestionar alumnos, verificar documentos, cambiar carrera, docentes y trámites', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    $carreraOrigen = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $planOrigen = $carreraOrigen->planesEstudio()->firstOrFail();
    $carreraDestino = Carrera::query()->where('odij_id', 133)->firstOrFail();
    $planDestino = $carreraDestino->planesEstudio()->firstOrFail();

    $alumno = Alumno::factory()->create();
    AlumnoCarrera::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carreraOrigen->id,
        'plan_estudio_id' => $planOrigen->id,
        'cohorte' => 2026,
        'estado' => 'activo',
    ]);

    Docente::factory()->create();

    Livewire::test(ListAlumnos::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$alumno])
        ->callAction(TestAction::make('cambiarCarrera')->table($alumno), data: [
            'carrera_origen_id' => $carreraOrigen->id,
            'carrera_destino_id' => $carreraDestino->id,
            'plan_destino_id' => $planDestino->id,
            'motivo' => 'Cambio solicitado en preceptoría',
        ])
        ->assertHasNoActionErrors();

    expect(
        AlumnoCarrera::query()
            ->where('alumno_id', $alumno->id)
            ->where('carrera_id', $carreraDestino->id)
            ->where('estado', 'activo')
            ->exists(),
    )->toBeTrue();

    $primerDocumento = $alumno->documentos()->firstOrFail();

    Livewire::test(DocumentosRelationManager::class, [
        'ownerRecord' => $alumno,
        'pageClass' => EditAlumno::class,
    ])
        ->assertOk()
        ->callAction(TestAction::make('actualizarEstado')->table($primerDocumento), data: [
            'estado' => EstadoDocumentoAlumno::Verificado->value,
            'presentado_fisico' => true,
            'observaciones' => 'Original a la vista',
        ])
        ->assertHasNoActionErrors();

    expect($primerDocumento->fresh()->estado)->toBe(EstadoDocumentoAlumno::Verificado);

    Livewire::test(ListDocentes::class)->assertOk();

    $tipoBegu = TipoTramite::query()->where('codigo', 'begu')->firstOrFail();
    $tramite = TramiteAcademico::query()->create([
        'codigo_seguimiento' => 'TRM-TEST-0001',
        'public_token' => (string) Str::uuid(),
        'alumno_id' => $alumno->id,
        'carrera_id' => $carreraDestino->id,
        'plan_estudio_id' => $planDestino->id,
        'tipo_tramite_id' => $tipoBegu->id,
        'estado' => EstadoTramiteAcademico::Solicitado,
        'datos_solicitud' => ['linea_transporte' => 'Línea 1'],
        'monto' => 0,
    ]);

    Livewire::test(ListTramiteAcademicos::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$tramite])
        ->callAction(TestAction::make('gestionarEstado')->table($tramite), data: [
            'estado' => EstadoTramiteAcademico::EnRevision->value,
            'observaciones' => 'Documentación en control',
        ])
        ->assertHasNoActionErrors()
        ->selectTableRecords([$tramite])
        ->callAction(TestAction::make('marcarCargadoEnPlataforma')->table()->bulk());

    expect($tramite->fresh()->estado)->toBe(EstadoTramiteAcademico::CargadoEnPlataforma);
});

it('restringe Auditoría, Tipos de Trámite y Configuración Académica exclusivamente al Superadmin', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    Livewire::test(ListAuditLogs::class)->assertForbidden();
    Livewire::test(CreateTipoTramite::class)->assertForbidden();
    Livewire::test(ConfiguracionAcademicaPage::class)->assertForbidden();

    $superadmin = User::factory()->create();
    $superadmin->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN);
    $this->actingAs($superadmin);

    Livewire::test(ListTipoTramites::class)->assertOk();
    Livewire::test(ListAuditLogs::class)->assertOk();

    Livewire::test(ConfiguracionAcademicaPage::class)
        ->assertOk()
        ->callAction('editarParametros', data: [
            'anios_vigencia_regularidad' => 3,
            'bloquear_choque_horario_materias' => true,
        ])
        ->assertHasNoActionErrors();

    expect(ConfiguracionAcademica::obtener('anios_vigencia_regularidad'))->toBe(3)
        ->and(ConfiguracionAcademica::obtener('bloquear_choque_horario_materias'))->toBeTrue()
        ->and(AuditLog::query()->where('accion', 'configuracion_academica_actualizada')->exists())->toBeTrue();
});
