<?php

use App\Enums\ActaVolanteEstado;
use App\Enums\LlamadoExamen;
use App\Filament\Pages\ActasVolantesPage;
use App\Filament\Resources\ConvocatoriaExamens\Pages\CreateConvocatoriaExamen;
use App\Filament\Resources\ConvocatoriaExamens\Pages\ListConvocatoriaExamens;
use App\Filament\Resources\FichaPermisoExamens\Pages\ListFichaPermisoExamens;
use App\Filament\Resources\MesaExamens\Pages\ListMesaExamens;
use App\Models\ActaVolante;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AuditLog;
use App\Models\Carrera;
use App\Models\ConvocatoriaExamen;
use App\Models\FichaPermisoExamen;
use App\Models\Materia;
use App\Models\MesaExamen;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

it('permite a preceptor gestionar convocatorias, mesas masivas, permisos, actas volantes y cerrar mesa en Filament v5', function (): void {
    Storage::fake('actas');

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    Livewire::test(ListConvocatoriaExamens::class)->assertOk();
    Livewire::test(CreateConvocatoriaExamen::class)
        ->fillForm([
            'nombre' => 'Mesa Febrero 2027',
            'fecha_inicio' => '2027-02-01 00:00:00',
            'fecha_fin' => '2027-02-20 23:59:59',
            'modo_cobro' => 'fijo_ficha',
            'monto' => 6000,
            'cantidad_llamados' => 2,
            'max_materias_por_ficha' => 8,
            'permite_multiples_llamados_misma_materia' => true,
            'permite_libre_sin_cursada' => false,
            'habilitado' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $convocatoria = ConvocatoriaExamen::query()->where('nombre', 'Mesa Febrero 2027')->firstOrFail();
    expect($preceptor->can('delete', $convocatoria))->toBeTrue();

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'anio' => 1]);

    Livewire::test(ListMesaExamens::class)
        ->assertOk()
        ->callAction('generarMesasMasivas', [
            'convocatoria_id' => $convocatoria->id,
            'carrera_id' => $carrera->id,
            'anio' => 1,
            'llamado' => LlamadoExamen::PrimerLlamado->value,
            'fecha' => '2027-02-15',
            'ciclo_lectivo' => 2027,
        ])
        ->assertHasNoActionErrors();

    $mesa = MesaExamen::query()->where('convocatoria_id', $convocatoria->id)->firstOrFail();
    expect($preceptor->can('delete', $convocatoria->fresh()))->toBeFalse();
    expect($preceptor->can('delete', $mesa))->toBeTrue();

    $alumno = Alumno::factory()->create();
    AlumnoCarrera::query()->create(['alumno_id' => $alumno->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2027]);

    Livewire::test(ListFichaPermisoExamens::class)
        ->assertOk()
        ->callAction('altaAdministrativa', [
            'alumno_id' => $alumno->id,
            'carrera_id' => $carrera->id,
            'convocatoria_id' => $convocatoria->id,
            'condicion' => 'regular',
            'mesa_examen_ids' => [$mesa->id],
            'motivo' => 'Exención autorizada por Dirección',
        ])
        ->assertHasNoActionErrors();

    expect(FichaPermisoExamen::query()->whereBelongsTo($alumno)->exists())->toBeTrue();
    expect(AuditLog::query()->where('accion', 'alta_administrativa_permiso_examen')->exists())->toBeTrue();
    expect($preceptor->can('delete', $mesa->fresh()))->toBeFalse();

    Livewire::test(ActasVolantesPage::class)
        ->assertOk()
        ->callAction('generarBorrador', [
            'mesa_examen_id' => $mesa->id,
            'condicion' => 'todas',
            'libro' => 'L-1',
            'folio' => 'F-1',
        ])
        ->assertHasNoActionErrors();

    $acta = ActaVolante::query()->where('mesa_examen_id', $mesa->id)->firstOrFail();

    Livewire::test(ActasVolantesPage::class)
        ->callTableAction('emitirPdf', $acta)
        ->assertHasNoTableActionErrors();

    expect($acta->fresh()->estado)->toBe(ActaVolanteEstado::Emitida);

    Livewire::test(ListMesaExamens::class)
        ->callTableAction('cerrarMesa', $mesa)
        ->assertHasNoTableActionErrors();

    expect($mesa->fresh()->estado)->toBe('cerrada');
    expect($acta->fresh()->estado)->toBe(ActaVolanteEstado::Cerrada);
});

it('restringe recursos y páginas de Mesas y Actas frente a rol alumno', function (): void {
    $alumnoUser = User::factory()->create();
    $alumnoUser->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $this->actingAs($alumnoUser);

    Livewire::test(ListConvocatoriaExamens::class)->assertForbidden();
    Livewire::test(ListMesaExamens::class)->assertForbidden();
    Livewire::test(ListFichaPermisoExamens::class)->assertForbidden();
    expect(ActasVolantesPage::canAccess())->toBeFalse();
});
