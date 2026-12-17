<?php

use App\Actions\Actas\EmitirActaVolanteAction;
use App\Actions\Actas\GuardarBorradorActaVolanteAction;
use App\Enums\LlamadoExamen;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\Analitico;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\ConvocatoriaExamen;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\FichaPermisoExamen;
use App\Models\Horario;
use App\Models\InscripcionMesa;
use App\Models\Materia;
use App\Models\MesaExamen;
use App\Models\User;
use App\Notifications\DocumentoAlumnoActualizadoNotification;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
    Storage::fake('public');
    Storage::fake('actas');
});

function crearAlumnoFase1(array $alumnoOverrides = []): array
{
    $user = User::factory()->create([
        'must_change_password' => false,
        'password_changed_at' => now(),
    ]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

    $alumno = Alumno::factory()->create([
        'user_id' => $user->id,
        'email' => $user->email,
        ...$alumnoOverrides,
    ]);

    return [$user, $alumno];
}

function crearDocenteFase1(array $docenteOverrides = []): array
{
    $user = User::factory()->create([
        'must_change_password' => false,
        'password_changed_at' => now(),
    ]);
    $user->assignRole(BackendRoleAssignments::ROLE_DOCENTE);

    $docente = Docente::factory()->create([
        'user_id' => $user->id,
        'email' => $user->email,
        ...$docenteOverrides,
    ]);

    return [$user, $docente];
}

it('emite acta volante institucional con paginación para más de 20 alumnos y nombre FichaPermiso en permisos', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create([
        'carrera_id' => $carrera->id,
        'modulo_id' => $mod1->id,
        'anio' => 2,
        'nombre' => 'Higiene y Seguridad en Contextos Reales',
    ]);

    $convocatoria = ConvocatoriaExamen::query()->create([
        'nombre' => 'Mayo 2027',
        'fecha_inicio' => now()->subDay(),
        'fecha_fin' => now()->addDays(10),
        'habilitado' => true,
    ]);

    [, $presidente] = crearDocenteFase1(['apellido' => 'GOMEZ', 'nombre' => 'CARLOS']);

    $mesa = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $materia->id,
        'fecha' => '2027-05-07',
        'llamado' => LlamadoExamen::PrimerLlamado,
        'ciclo_lectivo' => 2027,
        'presidente_id' => $presidente->id,
        'estado' => 'abierta',
    ]);

    for ($i = 1; $i <= 22; $i++) {
        $alumno = Alumno::factory()->create([
            'dni' => (string) (40000000 + $i),
            'apellido' => $i === 1 ? 'FLORES' : "APELLIDO{$i}",
            'nombre' => $i === 1 ? 'KAREN AYELÉN' : "NOMBRE{$i}",
        ]);

        InscripcionMesa::query()->create([
            'mesa_examen_id' => $mesa->id,
            'alumno_id' => $alumno->id,
            'condicion_inscripcion' => 'regular',
            'estado' => 'inscripto',
        ]);
    }

    $borrador = app(GuardarBorradorActaVolanteAction::class)->guardarParaMesa($mesa, $preceptor, 'regular', '12', '45');
    $emitida = app(EmitirActaVolanteAction::class)->handle($borrador, $preceptor);

    expect($emitida->cantidad_incluidos)->toBe(22);
    Storage::disk('actas')->assertExists((string) $emitida->pdf_path);
    $pdfBytes = Storage::disk('actas')->get((string) $emitida->pdf_path);
    expect(substr((string) $pdfBytes, 0, 5))->toBe('%PDF-');

    // Ficha permiso filename
    [$userAlu, $alu] = crearAlumnoFase1(['dni' => '41222333']);
    $ficha = FichaPermisoExamen::query()->create([
        'public_token' => (string) Str::uuid(),
        'alumno_id' => $alu->id,
        'dni' => $alu->dni,
        'apellido' => $alu->apellido,
        'nombres' => $alu->nombre,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'convocatoria_id' => $convocatoria->id,
        'turno' => 'tarde',
        'fecha' => '2027-05-07',
        'materias' => [['materia' => $materia->nombre, 'condicion' => 'regular', 'llamado' => 'primer_llamado', 'fecha' => '2027-05-07']],
        'monto' => 0,
        'status' => 'approved',
    ]);

    Sanctum::actingAs($userAlu);
    $downloadResp = $this->get("/api/alumno/mesas/permisos/{$ficha->public_token}/comprobante")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect((string) $downloadResp->headers->get('content-disposition'))
        ->toContain("FichaPermiso_{$ficha->dni}_{$ficha->public_token}.pdf");
});

it('aplica cooldown de 21 días y exime foto de perfil en alumno y docente', function (): void {
    [$userAlumno, $alumno] = crearAlumnoFase1(['telefono' => '388111111']);
    Sanctum::actingAs($userAlumno);

    // Primera edición de datos personales -> OK y activa cooldown
    $this->putJson('/api/alumno/perfil', [
        'telefono' => '388222222',
    ])
        ->assertOk()
        ->assertJsonPath('data.puede_editar_datos_personales', false);

    // Segunda edición antes de 21 días -> 422
    $this->putJson('/api/alumno/perfil', [
        'telefono' => '388333333',
    ])->assertUnprocessable();

    // Solo foto de perfil por POST multipart (sin cambiar datos) -> OK incluso en cooldown
    $this->post('/api/alumno/perfil', [
        'telefono' => '388222222',
        'foto_perfil' => UploadedFile::fake()->image('avatar-alumno.jpg'),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.puede_editar_datos_personales', false);

    expect($userAlumno->fresh()->foto_perfil)->not->toBeNull();

    // Luego de 21 días -> vuelve a habilitarse
    $alumno->update(['datos_personales_actualizados_at' => now()->subDays(22)]);
    $this->putJson('/api/alumno/perfil', [
        'telefono' => '388444444',
    ])
        ->assertOk()
        ->assertJsonPath('data.puede_editar_datos_personales', false)
        ->assertJsonPath('data.telefono', '388444444');

    // Misma regla para docente
    [$userDocente, $docente] = crearDocenteFase1(['telefono' => '388555555']);
    Sanctum::actingAs($userDocente);

    $this->putJson('/api/docente/perfil', [
        'telefono' => '388666666',
        'domicilio' => 'Calle Nueva 100',
        'titulo_academico' => 'Licenciado en Sistemas',
    ])
        ->assertOk()
        ->assertJsonPath('puede_editar_datos_personales', false)
        ->assertJsonPath('domicilio', 'Calle Nueva 100');

    $this->putJson('/api/docente/perfil', [
        'telefono' => '388777777',
    ])->assertUnprocessable();

    $this->post('/api/docente/perfil', [
        'telefono' => '388666666',
        'foto_perfil' => UploadedFile::fake()->image('avatar-docente.png'),
    ], ['Accept' => 'application/json'])->assertOk();

    expect($userDocente->fresh()->foto_perfil)->not->toBeNull();
});

it('permite al tribunal docente gestionar actas de mesas de examen y bloquea accesos indebidos', function (): void {
    [$userPresidente, $presidente] = crearDocenteFase1();
    [$userVocal, $vocal] = crearDocenteFase1();
    [$userAjeno] = crearDocenteFase1();
    [, $alumno1] = crearAlumnoFase1();
    [, $alumno2] = crearAlumnoFase1();

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);

    $convocatoria = ConvocatoriaExamen::query()->create([
        'nombre' => 'Julio 2027',
        'fecha_inicio' => now()->subDay(),
        'fecha_fin' => now()->addDays(10),
        'habilitado' => true,
    ]);

    $mesa = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $materia->id,
        'fecha' => '2027-07-15',
        'llamado' => LlamadoExamen::PrimerLlamado,
        'ciclo_lectivo' => 2027,
        'presidente_id' => $presidente->id,
        'vocal1_id' => $vocal->id,
        'estado' => 'abierta',
    ]);

    $otraMesa = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $materia->id,
        'fecha' => '2027-07-20',
        'llamado' => LlamadoExamen::SegundoLlamado,
        'ciclo_lectivo' => 2027,
        'estado' => 'abierta',
    ]);

    $insc1 = InscripcionMesa::query()->create([
        'mesa_examen_id' => $mesa->id,
        'alumno_id' => $alumno1->id,
        'condicion_inscripcion' => 'regular',
        'estado' => 'inscripto',
    ]);
    $insc2 = InscripcionMesa::query()->create([
        'mesa_examen_id' => $mesa->id,
        'alumno_id' => $alumno2->id,
        'condicion_inscripcion' => 'libre',
        'estado' => 'inscripto',
    ]);
    $inscOtra = InscripcionMesa::query()->create([
        'mesa_examen_id' => $otraMesa->id,
        'alumno_id' => $alumno1->id,
        'condicion_inscripcion' => 'regular',
        'estado' => 'inscripto',
    ]);

    // Docente ajeno al tribunal -> 403
    Sanctum::actingAs($userAjeno);
    $this->getJson('/api/docente/mis-mesas')
        ->assertOk()
        ->assertJsonCount(0, 'data');
    $this->getJson("/api/docente/mesas/{$mesa->id}")->assertForbidden();

    // Vocal o Presidente del tribunal -> accede, carga notas y cierra
    Sanctum::actingAs($userVocal);
    $this->getJson('/api/docente/mis-mesas')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rol_tribunal', 'vocal1');

    // Anti-IDOR de inscripción perteneciente a otra mesa -> 404
    $this->postJson("/api/docente/mesas/{$mesa->id}/notas", [
        'inscripcion_mesa_id' => $inscOtra->id,
        'nota' => 8,
    ])->assertNotFound();

    Sanctum::actingAs($userPresidente);
    $this->getJson("/api/docente/mesas/{$mesa->id}")
        ->assertOk()
        ->assertJsonCount(2, 'data.inscripciones_mesa');

    $this->postJson("/api/docente/mesas/{$mesa->id}/notas", [
        'inscripcion_mesa_id' => $insc1->id,
        'nota' => 8,
        'libro' => 'L-20',
        'folio' => 'F-15',
    ])
        ->assertOk()
        ->assertJsonPath('inscripcion.estado', 'aprobado')
        ->assertJsonPath('inscripcion.nota', 8);

    // Cerrar mesa marca alumno2 como ausente y consolida analítico de alumno1
    $this->postJson("/api/docente/mesas/{$mesa->id}/cerrar")
        ->assertOk()
        ->assertJsonPath('aprobados_consolidados', 1)
        ->assertJsonPath('ausentes_marcados', 1);

    expect($insc2->fresh()->estado)->toBe('ausente')
        ->and($mesa->fresh()->estado)->toBe('cerrada')
        ->and(Analitico::query()->where('alumno_id', $alumno1->id)->where('materia_id', $materia->id)->exists())->toBeTrue();
});

it('expone agenda semanal del alumno, elimina notificaciones con anti-IDOR y acepta alias login', function (): void {
    $userA = User::factory()->create([
        'userName' => '45123123',
        'must_change_password' => false,
        'password_changed_at' => now(),
    ]);
    $userA->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $alumnoA = Alumno::factory()->create([
        'user_id' => $userA->id,
        'dni' => '45123123',
        'email' => $userA->email,
    ]);
    [$userB] = crearAlumnoFase1(['dni' => '45999999']);

    // Login usando campo `login` (alias del frontend)
    $this->postJson('/api/login', [
        'login' => '45123123',
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJsonPath('user.userName', $userA->userName);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $materia = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'nombre' => 'Base de Datos']);

    AlumnoCarrera::query()->create([
        'alumno_id' => $alumnoA->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'cohorte' => 2027,
        'estado' => 'activo',
    ]);

    [, $docente] = crearDocenteFase1(['apellido' => 'RUIZ', 'nombre' => 'LAURA']);
    $curso = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'ciclo_lectivo' => 2027, 'nombre' => '1° A']);
    $clase = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $materia->id, 'docente_id' => $docente->id]);

    Horario::query()->create([
        'clase_id' => $clase->id,
        'dia_semana' => 'miercoles',
        'hora_inicio' => '18:00:00',
        'hora_fin' => '20:00:00',
        'aula' => 'Aula 4',
    ]);

    Cursada::query()->create([
        'alumno_id' => $alumnoA->id,
        'clase_id' => $clase->id,
        'ciclo_lectivo' => 2027,
        'modalidad' => 'regular',
        'estado' => 'cursando',
        'tipo_inscripcion' => 'normal',
    ]);

    $convocatoria = ConvocatoriaExamen::query()->create([
        'nombre' => 'Turno Julio 2027',
        'fecha_inicio' => now()->subDay(),
        'fecha_fin' => now()->addDays(5),
        'habilitado' => true,
    ]);
    $mesa = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $materia->id,
        'fecha' => '2027-07-10',
        'hora' => '09:00:00',
        'llamado' => LlamadoExamen::PrimerLlamado,
        'ciclo_lectivo' => 2027,
        'aula' => 'Lab 1',
        'estado' => 'abierta',
    ]);
    InscripcionMesa::query()->create([
        'mesa_examen_id' => $mesa->id,
        'alumno_id' => $alumnoA->id,
        'condicion_inscripcion' => 'regular',
        'estado' => 'inscripto',
    ]);

    Sanctum::actingAs($userA);

    $this->getJson('/api/alumno/agenda')
        ->assertOk()
        ->assertJsonCount(1, 'cursos')
        ->assertJsonPath('cursos.0.horarios.Miércoles.0.materia.nombre', 'Base de Datos')
        ->assertJsonPath('cursos.0.horarios.Miércoles.0.hora_inicio', '18:00')
        ->assertJsonCount(1, 'proximos_examenes');

    // Delete notification + anti-IDOR 404
    $doc = $alumnoA->documentos()->firstOrFail();
    $userA->notify(new DocumentoAlumnoActualizadoNotification($doc));
    $notifId = (string) $userA->notifications()->firstOrFail()->id;

    Sanctum::actingAs($userB);
    $this->deleteJson("/api/notificaciones/{$notifId}")->assertNotFound();

    Sanctum::actingAs($userA);
    $this->deleteJson("/api/notificaciones/{$notifId}")->assertOk()->assertJsonPath('ok', true);
    expect($userA->notifications()->count())->toBe(0);
});
