<?php

use App\Actions\Actas\AnularActaVolanteAction;
use App\Actions\Actas\EmitirActaVolanteAction;
use App\Actions\Actas\GuardarBorradorActaVolanteAction;
use App\Actions\Mesas\CerrarMesaExamenAction;
use App\Actions\Mesas\RegistrarNotaInscripcionMesaAction;
use App\Enums\ActaVolanteEstado;
use App\Enums\ActaVolanteEstadoNomina;
use App\Enums\LlamadoExamen;
use App\Models\ActaVolanteEvento;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\Analitico;
use App\Models\Carrera;
use App\Models\ConvocatoriaExamen;
use App\Models\InscripcionMesa;
use App\Models\Materia;
use App\Models\MesaExamen;
use App\Models\NotaAuditoria;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

it('cifra datos sensibles en acta_volante_inscriptos, permite exclusión, emisión PDF inmutable y anulación', function (): void {
    Storage::fake('actas');

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'anio' => 1]);

    $convocatoria = ConvocatoriaExamen::query()->create([
        'nombre' => 'Diciembre 2026',
        'fecha_inicio' => now()->subDay(),
        'fecha_fin' => now()->addDays(10),
        'habilitado' => true,
    ]);

    $mesa = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $materia->id,
        'fecha' => '2026-12-20',
        'llamado' => LlamadoExamen::PrimerLlamado,
        'ciclo_lectivo' => 2026,
        'estado' => 'abierta',
    ]);

    $alumno1 = Alumno::factory()->create(['dni' => '40111222', 'apellido' => 'ALVAREZ', 'nombre' => 'MARIA']);
    $alumno2 = Alumno::factory()->create(['dni' => '40333444', 'apellido' => 'ZAPATA', 'nombre' => 'PEDRO']);

    InscripcionMesa::query()->create(['mesa_examen_id' => $mesa->id, 'alumno_id' => $alumno1->id, 'condicion_inscripcion' => 'regular', 'estado' => 'inscripto']);
    InscripcionMesa::query()->create(['mesa_examen_id' => $mesa->id, 'alumno_id' => $alumno2->id, 'condicion_inscripcion' => 'regular', 'estado' => 'inscripto']);

    $borradorAction = app(GuardarBorradorActaVolanteAction::class);
    $acta = $borradorAction->guardarParaMesa($mesa, $preceptor, 'todas', 'L-10', 'F-20');

    expect($acta->estado)->toBe(ActaVolanteEstado::Borrador);
    expect($acta->cantidad_total)->toBe(2);
    expect($acta->cantidad_incluidos)->toBe(2);

    $rawDni = DB::table('acta_volante_inscriptos')->where('alumno_id', $alumno1->id)->value('dni');
    expect($rawDni)->not->toBe('40111222');

    $inscriptoZapata = $acta->inscriptos->firstWhere('alumno_id', $alumno2->id);
    $acta = $borradorAction->excluirInscripto($inscriptoZapata, $preceptor, 'Falta documentación');
    expect($acta->cantidad_incluidos)->toBe(1);
    expect($acta->cantidad_excluidos)->toBe(1);
    expect($acta->inscriptos->firstWhere('alumno_id', $alumno2->id)->estado_nomina)->toBe(ActaVolanteEstadoNomina::Excluido);

    $emitida = app(EmitirActaVolanteAction::class)->handle($acta, $preceptor);
    expect($emitida->estado)->toBe(ActaVolanteEstado::Emitida);
    expect($emitida->active_draft_key)->toBeNull();
    expect($emitida->pdf_sha256)->not->toBeNull();
    expect($emitida->content_hash)->not->toBeNull();
    Storage::disk('actas')->assertExists((string) $emitida->pdf_path);

    $anulada = app(AnularActaVolanteAction::class)->handle($emitida, $preceptor, 'Error de libro');
    expect($anulada->estado)->toBe(ActaVolanteEstado::Anulada);

    $borradorV2 = $borradorAction->guardarParaMesa($mesa, $preceptor, 'todas', 'L-11', 'F-21', $anulada->id);
    expect($borradorV2->version)->toBe(2);
    expect($borradorV2->reemplaza_acta_volante_id)->toBe($anulada->id);

    $emitidaV2 = app(EmitirActaVolanteAction::class)->handle($borradorV2, $preceptor);
    expect($emitidaV2->estado)->toBe(ActaVolanteEstado::Emitida);
});

it('cierra mesa en cascada consolidando aprobados en analiticos, marcando ausentes y cerrando actas emitidas', function (): void {
    Storage::fake('actas');

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'anio' => 1]);

    $convocatoria = ConvocatoriaExamen::query()->create([
        'nombre' => 'Diciembre 2026',
        'fecha_inicio' => now()->subDay(),
        'fecha_fin' => now()->addDays(10),
        'habilitado' => true,
    ]);

    $mesa = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $materia->id,
        'fecha' => '2026-12-20',
        'llamado' => LlamadoExamen::PrimerLlamado,
        'ciclo_lectivo' => 2026,
        'estado' => 'abierta',
    ]);

    $alumnoAprobado = Alumno::factory()->create();
    $alumnoAusente = Alumno::factory()->create();
    $alumnoYaPromocionado = Alumno::factory()->create();

    foreach ([$alumnoAprobado, $alumnoAusente, $alumnoYaPromocionado] as $al) {
        AlumnoCarrera::query()->create(['alumno_id' => $al->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2026]);
    }

    Analitico::query()->create([
        'alumno_id' => $alumnoYaPromocionado->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'materia_id' => $materia->id,
        'condicion_final' => 'Promocion',
        'nota_final' => 9,
    ]);

    $inscAprobado = InscripcionMesa::query()->create(['mesa_examen_id' => $mesa->id, 'alumno_id' => $alumnoAprobado->id, 'condicion_inscripcion' => 'regular', 'estado' => 'inscripto']);
    $inscAusente = InscripcionMesa::query()->create(['mesa_examen_id' => $mesa->id, 'alumno_id' => $alumnoAusente->id, 'condicion_inscripcion' => 'regular', 'estado' => 'inscripto']);
    $inscYaProm = InscripcionMesa::query()->create(['mesa_examen_id' => $mesa->id, 'alumno_id' => $alumnoYaPromocionado->id, 'condicion_inscripcion' => 'regular', 'estado' => 'inscripto']);

    $actaBorrador = app(GuardarBorradorActaVolanteAction::class)->guardarParaMesa($mesa, $preceptor);
    $actaEmitida = app(EmitirActaVolanteAction::class)->handle($actaBorrador, $preceptor);

    $registrarNota = app(RegistrarNotaInscripcionMesaAction::class);
    $registrarNota->handle($inscAprobado, 'aprobado', 8.0, 'L-20', 'F-55', null, $preceptor);
    $registrarNota->handle($inscYaProm, 'aprobado', 6.0, 'L-20', 'F-56', null, $preceptor);

    $resumen = app(CerrarMesaExamenAction::class)->handle($mesa, $preceptor);

    expect($resumen['aprobados_consolidados'])->toBe(2);
    expect($resumen['ausentes_marcados'])->toBe(1);
    expect($resumen['actas_cerradas'])->toBe(1);

    expect($mesa->fresh()->estado)->toBe('cerrada');
    expect($inscAusente->fresh()->estado)->toBe('ausente');

    $analiticoNuevo = Analitico::query()->where('alumno_id', $alumnoAprobado->id)->where('materia_id', $materia->id)->firstOrFail();
    expect($analiticoNuevo->condicion_final)->toBe('Examen Final');
    expect((float) $analiticoNuevo->nota_final)->toBe(8.0);
    expect($analiticoNuevo->acta_volante_id)->toBe($actaEmitida->id);

    $analiticoPrevio = Analitico::query()->where('alumno_id', $alumnoYaPromocionado->id)->where('materia_id', $materia->id)->firstOrFail();
    expect($analiticoPrevio->condicion_final)->toBe('Promocion');
    expect((float) $analiticoPrevio->nota_final)->toBe(9.0);

    $actaCerrada = $actaEmitida->fresh('inscriptos');
    expect($actaCerrada->estado)->toBe(ActaVolanteEstado::Cerrada);
    expect($actaCerrada->inscriptos->firstWhere('alumno_id', $alumnoAprobado->id)->estado_academico)->toBe('aprobado');
    expect((float) $actaCerrada->inscriptos->firstWhere('alumno_id', $alumnoAprobado->id)->nota_snapshot)->toBe(8.0);
    expect(ActaVolanteEvento::query()->where('acta_volante_id', $actaCerrada->id)->where('evento', 'acta_cerrada_por_mesa')->exists())->toBeTrue();
    expect(NotaAuditoria::query()->where('alumno_id', $alumnoAusente->id)->where('origen', 'cierre_mesa_ausente')->exists())->toBeTrue();
});
