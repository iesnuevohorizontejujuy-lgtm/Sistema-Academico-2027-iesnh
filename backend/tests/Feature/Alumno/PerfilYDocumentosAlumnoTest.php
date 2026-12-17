<?php

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\TipoDocumentoAlumno;
use App\Models\Alumno;
use App\Models\AlumnoDocumento;
use App\Models\AuditLog;
use App\Models\Localidad;
use App\Models\User;
use App\Services\Alumno\AlumnoDocumentoService;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(BackendAccessSeeder::class);
    Storage::fake('local');
});

function crearUsuarioAlumnoConPerfil(array $alumnoOverrides = []): array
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

it('inicializa los 5 documentos del legajo al crear un alumno y permite consultar localidades y actualizar perfil', function (): void {
    $localidadJujuy = Localidad::query()->create([
        'nombre' => 'San Salvador de Jujuy',
        'departamento' => 'Dr. Manuel Belgrano',
        'provincia' => 'JUJUY',
        'codigo_postal' => '4600',
    ]);
    Localidad::query()->create([
        'nombre' => 'Palpalá',
        'departamento' => 'Palpalá',
        'provincia' => 'JUJUY',
        'codigo_postal' => '4612',
    ]);

    [$user, $alumno] = crearUsuarioAlumnoConPerfil();

    expect($alumno->documentos()->count())->toBe(count(TipoDocumentoAlumno::cases()));
    expect($alumno->legajoCompleto())->toBeFalse();

    Sanctum::actingAs($user);

    $this->getJson('/api/localidades?search=Salvador')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'San Salvador de Jujuy');

    $this->getJson('/api/alumno/perfil')
        ->assertOk()
        ->assertJsonPath('data.dni', $alumno->dni)
        ->assertJsonPath('data.legajo_completo', false);

    $this->putJson('/api/alumno/perfil', [
        'email' => 'nuevo-correo@iesnh.edu.ar',
        'telefono' => '388-4001122',
        'domicilio' => 'Av. Fascio 123',
        'localidad_id' => $localidadJujuy->id,
        'anio_egreso' => 2023,
    ])
        ->assertOk()
        ->assertJsonPath('data.email', 'nuevo-correo@iesnh.edu.ar')
        ->assertJsonPath('data.localidad.nombre', 'San Salvador de Jujuy');

    $alumno->refresh();
    $user->refresh();
    expect($alumno->datos_personales_actualizados_at)->not->toBeNull();
    expect($user->email)->toBe('nuevo-correo@iesnh.edu.ar');
});

it('permite subir, descargar y verificar documentos con notificaciones e impide IDOR entre alumnos', function (): void {
    [$userA, $alumnoA] = crearUsuarioAlumnoConPerfil();
    [$userB, $alumnoB] = crearUsuarioAlumnoConPerfil();

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    Sanctum::actingAs($userA);

    $uploadResponse = $this->post('/api/alumno/documentos', [
        'tipo_documento' => TipoDocumentoAlumno::DniFrente->value,
        'archivo' => UploadedFile::fake()->create('dni-frente.pdf', 150, 'application/pdf'),
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.tipo_documento', TipoDocumentoAlumno::DniFrente->value)
        ->assertJsonPath('data.estado', EstadoDocumentoAlumno::PresentadoDigital->value)
        ->assertJsonPath('data.tiene_archivo', true);

    $docId = (int) $uploadResponse->json('data.id');

    $this->getJson('/api/alumno/documentos')
        ->assertOk()
        ->assertJsonPath('legajo_completo', false)
        ->assertJsonCount(5, 'data');

    $this->get("/api/alumno/documentos/{$docId}/archivo")
        ->assertOk();

    // Anti-IDOR: Alumno B no puede descargar el archivo de Alumno A
    Sanctum::actingAs($userB);
    $this->get("/api/alumno/documentos/{$docId}/archivo")
        ->assertNotFound();

    /** @var AlumnoDocumento $doc */
    $doc = AlumnoDocumento::query()->findOrFail($docId);
    $documentoService = app(AlumnoDocumentoService::class);

    // Observar exige comentario
    expect(fn () => $documentoService->actualizarEstadoPreceptor(
        documento: $doc,
        nuevoEstado: EstadoDocumentoAlumno::Observado,
        actor: $preceptor,
        observaciones: null,
    ))->toThrow(ValidationException::class);

    // Observar con motivo genera notificación y AuditLog
    $documentoService->actualizarEstadoPreceptor(
        documento: $doc,
        nuevoEstado: EstadoDocumentoAlumno::Observado,
        actor: $preceptor,
        presentadoFisico: false,
        observaciones: 'La imagen está cortada en el margen inferior.',
    );

    // Alumno A re-sube digital y pasa nuevamente a PresentadoDigital
    Sanctum::actingAs($userA);
    $this->post('/api/alumno/documentos', [
        'tipo_documento' => TipoDocumentoAlumno::DniFrente->value,
        'archivo' => UploadedFile::fake()->image('dni-frente-legible.jpg'),
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.estado', EstadoDocumentoAlumno::PresentadoDigital->value);

    // Preceptor verifica todos los documentos del legajo
    foreach ($alumnoA->documentos()->get() as $item) {
        $documentoService->actualizarEstadoPreceptor(
            documento: $item,
            nuevoEstado: EstadoDocumentoAlumno::Verificado,
            actor: $preceptor,
            presentadoFisico: true,
            observaciones: 'Verificado correctamente.',
        );
    }

    expect($alumnoA->fresh()->legajoCompleto())->toBeTrue();
    expect(AuditLog::query()->where('accion', 'documento_alumno_actualizado')->count())->toBe(6);

    // Notificaciones API + anti-IDOR 404
    $notifResp = $this->getJson('/api/notificaciones')
        ->assertOk();

    expect($notifResp->json('unread_count'))->toBe(6);
    $notifId = (string) $notifResp->json('data.0.id');

    Sanctum::actingAs($userB);
    $this->postJson("/api/notificaciones/{$notifId}/leer")
        ->assertNotFound();

    Sanctum::actingAs($userA);
    $this->postJson("/api/notificaciones/{$notifId}/leer")
        ->assertOk();

    expect($this->getJson('/api/notificaciones')->json('unread_count'))->toBe(5);

    $this->postJson('/api/notificaciones/leer-todas')
        ->assertOk();

    expect($this->getJson('/api/notificaciones')->json('unread_count'))->toBe(0);
});
