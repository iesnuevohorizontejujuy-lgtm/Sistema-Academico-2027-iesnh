<?php

use App\Actions\Academico\GuardarRegistroHistoriaAcademicaAction;
use App\Actions\Academico\ImportarHistoriaAcademicaAction;
use App\Exports\PlantillaHistoriaAcademicaExport;
use App\Filament\Pages\LibroMatrizPage;
use App\Filament\Resources\Alumnos\Pages\EditAlumno;
use App\Filament\Resources\Alumnos\RelationManagers\AnaliticoRelationManager;
use App\Filament\Resources\Alumnos\RelationManagers\HistoriaAcademicaRelationManager;
use App\Filament\Resources\Cursadas\Pages\ListCursadas;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\Analitico;
use App\Models\AuditLog;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Materia;
use App\Models\NotaAuditoria;
use App\Models\User;
use App\Services\Analiticos\SituacionAcademicaService;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

it('muestra el analítico del alumno y protege su acceso', function (): void {
    $preceptor = User::factory()->create()->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    [$alumno, $otroAlumno] = Alumno::factory()->count(2)->create()->all();
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $materia = Materia::factory()->create([
        'nombre' => 'Historia académica de prueba',
        'carrera_id' => $carrera->id,
        'modulo_id' => $plan->modulos()->firstOrFail()->id,
    ]);
    $datos = [
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'materia_id' => $materia->id,
        'condicion_final' => 'Examen Final',
        'nota_final' => 8,
        'fecha_nota_final' => '2025-12-10',
    ];
    $registro = $alumno->analiticos()->create($datos);
    $otroRegistro = $otroAlumno->analiticos()->create($datos);
    $propiedades = ['ownerRecord' => $alumno, 'pageClass' => EditAlumno::class];

    Livewire::test(EditAlumno::class, ['record' => $alumno->getRouteKey()])
        ->assertSee('Analítico');

    Livewire::test(AnaliticoRelationManager::class, $propiedades)
        ->assertCanSeeTableRecords([$registro])
        ->assertCanNotSeeTableRecords([$otroRegistro])
        ->assertSee('Historia académica de prueba')
        ->assertSee('10/12/2025');

    $this->actingAs(User::factory()->create()->givePermissionTo('alumnos.view'));

    Livewire::test(AnaliticoRelationManager::class, $propiedades)->assertForbidden();
});

it('muestra únicamente las cursadas del alumno en su historia académica', function (): void {
    $preceptor = User::factory()->create()->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    [$alumno, $otroAlumno] = Alumno::factory()->count(2)->create()->all();
    $clase = Clase::factory()->create();
    $datos = ['clase_id' => $clase->id, 'ciclo_lectivo' => 2027, 'estado' => 'cursando'];
    $cursada = $alumno->cursadas()->create($datos);
    $otraCursada = $otroAlumno->cursadas()->create($datos);
    $propiedades = ['ownerRecord' => $alumno, 'pageClass' => EditAlumno::class];

    Livewire::test(EditAlumno::class, ['record' => $alumno->getRouteKey()])
        ->assertSee('Historia académica')
        ->assertSee('Analítico');

    Livewire::test(HistoriaAcademicaRelationManager::class, $propiedades)
        ->assertCanSeeTableRecords([$cursada])
        ->assertCanNotSeeTableRecords([$otraCursada])
        ->assertSee($clase->materia->nombre)
        ->assertSee('2027');

    $this->actingAs(User::factory()->create()->givePermissionTo('alumnos.view'));

    Livewire::test(HistoriaAcademicaRelationManager::class, $propiedades)->assertForbidden();
});

it('protege analiticos aprobados y registra respaldo al rectificar con motivo', function (): void {
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);
    $alumno = Alumno::factory()->create();
    AlumnoCarrera::query()->create(['alumno_id' => $alumno->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2025]);

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $action = app(GuardarRegistroHistoriaAcademicaAction::class);

    $analitico = $action->handle(
        alumno: $alumno,
        materia: $materia,
        condicionFinal: 'Examen Final',
        notaFinal: 8.0,
        fechaNotaFinal: '2025-12-10',
        libro: 'L-12',
        folio: 'F-45',
        actorId: $preceptor->id,
    );

    $action->handle(
        alumno: $alumno,
        materia: $materia,
        condicionFinal: 'Adeuda',
        notaFinal: null,
        sobrescribirAprobada: false,
        actorId: $preceptor->id,
    );

    expect($analitico->fresh()->condicion_final)->toBe('Examen Final');
    expect((float) $analitico->fresh()->nota_final)->toBe(8.0);

    $action->handle(
        alumno: $alumno,
        materia: $materia,
        condicionFinal: 'Examen Final',
        notaFinal: 9.0,
        fechaNotaFinal: '2025-12-10',
        libro: 'L-12',
        folio: 'F-46',
        sobrescribirAprobada: true,
        actorId: $preceptor->id,
        motivo: 'Rectificación por acta rectificativa',
    );

    expect((float) $analitico->fresh()->nota_final)->toBe(9.0);
    expect(NotaAuditoria::query()->where('alumno_id', $alumno->id)->where('materia_id', $materia->id)->count())->toBe(2);
    expect(AuditLog::query()->where('accion', 'rectificacion_libro_matriz')->where('entidad_id', $analitico->id)->exists())->toBeTrue();
});

it('expone situación académica del alumno y genera certificado analítico PDF escapando HTML', function (): void {
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();

    $mat1 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'anio' => 1, 'orden' => 1, 'nombre' => 'Álgebra']);
    $mat2 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'anio' => 1, 'orden' => 2, 'nombre' => 'Programación I']);

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $alumno = Alumno::factory()->create([
        'user_id' => $user->id,
        'apellido' => "D'Angelo <script>xss()</script>",
    ]);
    AlumnoCarrera::query()->create(['alumno_id' => $alumno->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2026]);

    Analitico::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'materia_id' => $mat1->id,
        'condicion_final' => 'Promocion',
        'nota_final' => 9.0,
        'fecha_nota_final' => '2026-11-20',
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/alumno/situacion-academica')
        ->assertOk()
        ->assertJsonPath('resumen.total_materias', 2)
        ->assertJsonPath('resumen.aprobadas', 1)
        ->assertJsonPath('resumen.pendientes', 1)
        ->assertJsonPath('resumen.promedio', 9)
        ->assertJsonPath('resumen.porcentaje_avance', 50);

    $pdf = $this->get('/api/alumno/analitico/descargar')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($pdf->getContent())->toStartWith('%PDF-');

    $situacion = app(SituacionAcademicaService::class)->obtenerParaAlumno($alumno);
    $html = view('pdf.certificado-analitico', ['situacion' => $situacion, 'emitidoEn' => '16/12/2026'])->render();
    expect($html)
        ->toContain('&lt;script&gt;xss()&lt;/script&gt;')
        ->not->toContain('<script>xss()</script>');
});

it('exporta plantilla Excel e importa historia académica masiva', function (): void {
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'codigo' => 'ALG-101', 'nombre' => 'Álgebra']);
    $alumno = Alumno::factory()->create(['dni' => '41222333']);

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    Storage::fake('local');
    Excel::store(new PlantillaHistoriaAcademicaExport($plan->id), 'plantilla-test.xlsx', 'local');
    expect(Storage::disk('local')->exists('plantilla-test.xlsx'))->toBeTrue();

    $csv = "dni,materia_codigo,materia_nombre,condicion_final,nota_final,fecha_nota_final,libro,folio\n".
        "41222333,ALG-101,Álgebra,Examen Final,8,2026-07-10,L-1,F-10\n".
        "99999999,ALG-101,Álgebra,Examen Final,7,2026-07-10,L-1,F-11\n";
    Storage::disk('local')->put('import-test.csv', $csv);

    $resumen = app(ImportarHistoriaAcademicaAction::class)->importarArchivo(
        planEstudioId: $plan->id,
        archivo: Storage::disk('local')->path('import-test.csv'),
        actor: $preceptor,
    );

    expect($resumen['procesadas'])->toBe(1);
    expect($resumen['omitidas'])->toBe(1);
    expect($resumen['errores'])->toHaveCount(1);

    $analitico = Analitico::query()->where('alumno_id', $alumno->id)->where('materia_id', $materia->id)->firstOrFail();
    expect($analitico->libro)->toBe('L-1');
    expect($analitico->folio)->toBe('F-10');
});

it('permite a preceptor operar LibroMatrizPage y rectificar cursada en Filament v5, y bloquea a alumno', function (): void {
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);
    $curso = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'ciclo_lectivo' => 2026]);
    $clase = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $materia->id]);
    $alumno = Alumno::factory()->create();
    AlumnoCarrera::query()->create(['alumno_id' => $alumno->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2026]);
    $cursada = Cursada::query()->create(['alumno_id' => $alumno->id, 'clase_id' => $clase->id, 'ciclo_lectivo' => 2026, 'estado' => 'libre', 'nota_final' => 2]);

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    Livewire::test(LibroMatrizPage::class)
        ->assertOk()
        ->callAction('cargarNotaCelda', [
            'alumno_id' => $alumno->id,
            'materia_id' => $materia->id,
            'condicion_final' => 'Equivalencia',
            'nota_final' => 7,
            'fecha_nota_final' => '2026-10-15',
            'libro' => 'L-5',
            'folio' => 'F-9',
            'motivo' => 'Carga por equivalencia',
        ])
        ->assertHasNoActionErrors();

    expect(Analitico::query()->where('alumno_id', $alumno->id)->where('materia_id', $materia->id)->firstOrFail()->condicion_final)->toBe('Equivalencia');

    Livewire::test(ListCursadas::class)
        ->assertOk()
        ->callTableAction('rectificarCursada', $cursada, [
            'estado' => 'regularizado',
            'nota_final' => 6,
            'fecha_nota_final' => '2026-11-01',
            'motivo' => 'Revisión de examen finalización cursada',
        ])
        ->assertHasNoTableActionErrors();

    expect($cursada->fresh()->estado)->toBe('regularizado');

    $alumnoUser = User::factory()->create();
    $alumnoUser->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $this->actingAs($alumnoUser);

    expect(LibroMatrizPage::canAccess())->toBeFalse();
    Livewire::test(ListCursadas::class)->assertForbidden();
});
