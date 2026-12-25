<?php

use App\Actions\Academico\GuardarRegistroHistoriaAcademicaAction;
use App\Contracts\Pagos\MercadoPagoGateway;
use App\Enums\EstadoDocumentoAlumno;
use App\Enums\EstadoTramiteAcademico;
use App\Exports\TramitesBeguExport;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\Carrera;
use App\Models\Curso;
use App\Models\Materia;
use App\Models\TipoTramite;
use App\Models\TramiteAcademico;
use App\Models\User;
use App\Services\Alumno\AlumnoDocumentoService;
use App\Services\Pagos\Dto\CreatePreferenceData;
use App\Services\Pagos\Dto\PreferenceResult;
use App\Services\Pagos\Dto\VerifiedPaymentData;
use App\Services\Tramites\TramiteAcademicoService;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Database\Seeders\TiposTramiteSeeder;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\mock;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
        TiposTramiteSeeder::class,
    ]);
    Storage::fake('local');
});

function firmarWebhookTramite(string $dataId, string $requestId, int $ts, string $secret): string
{
    $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts};";
    $v1 = hash_hmac('sha256', $manifest, $secret);

    return "ts={$ts},v1={$v1}";
}

function crearAlumnoEnCarrera(Carrera $carrera, int $cohorte = 2027): array
{
    $user = User::factory()->create([
        'must_change_password' => false,
        'password_changed_at' => now(),
    ]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

    $alumno = Alumno::factory()->create([
        'user_id' => $user->id,
        'email' => $user->email,
        'domicilio' => 'Belgrano 450',
    ]);

    $plan = $carrera->planesEstudio()->firstOrFail();

    AlumnoCarrera::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'cohorte' => $cohorte,
        'estado' => 'activo',
    ]);

    return [$user, $alumno, $plan];
}

it('valida legajo y 100% del plan para titulo_en_tramite y cursado activo para certificado_regular', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    [$user, $alumno, $plan] = crearAlumnoEnCarrera($carrera);

    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $mat1 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);
    $mat2 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);

    Sanctum::actingAs($user);

    $this->getJson('/api/alumno/tramites/tipos')
        ->assertOk()
        ->assertJsonCount(6, 'data');

    // Sin cursado activo bloquea certificado_regular
    $this->postJson('/api/alumno/tramites', [
        'codigo' => 'certificado_regular',
        'carrera_id' => $carrera->id,
    ])->assertUnprocessable();

    // Con alumno_curso en ciclo actual permite certificado_regular
    $curso = Curso::factory()->create([
        'carrera_id' => $carrera->id,
        'modulo_id' => $mod1->id,
        'ciclo_lectivo' => now()->year,
    ]);
    AlumnoCurso::query()->create([
        'alumno_id' => $alumno->id,
        'curso_id' => $curso->id,
        'ciclo_lectivo' => now()->year,
        'matricula_pagada' => true,
    ]);

    $certResp = $this->postJson('/api/alumno/tramites', [
        'codigo' => 'certificado_regular',
        'carrera_id' => $carrera->id,
        'datos_solicitud' => ['destinatario' => 'Banco Nación'],
    ])->assertCreated();

    $certToken = (string) $certResp->json('data.public_token');
    $certTramite = TramiteAcademico::query()->where('public_token', $certToken)->firstOrFail();

    app(TramiteAcademicoService::class)->transicionarEstado(
        tramite: $certTramite,
        nuevoEstado: EstadoTramiteAcademico::Aprobado,
        actor: $preceptor,
        observaciones: 'Constancia emitida.',
    );

    $this->get("/api/alumno/tramites/{$certToken}/pdf")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // titulo_en_tramite falla sin legajo completo ni plan 100% aprobado
    $this->postJson('/api/alumno/tramites', [
        'codigo' => 'titulo_en_tramite',
        'carrera_id' => $carrera->id,
    ])->assertUnprocessable();

    // Verificamos los 5 documentos del legajo
    $documentoService = app(AlumnoDocumentoService::class);
    foreach ($alumno->documentos()->get() as $doc) {
        $documentoService->actualizarEstadoPreceptor(
            documento: $doc,
            nuevoEstado: EstadoDocumentoAlumno::Verificado,
            actor: $preceptor,
            presentadoFisico: true,
        );
    }

    // Aprobamos solo 1 de 2 materias -> sigue rechazando
    $guardarHistoria = app(GuardarRegistroHistoriaAcademicaAction::class);
    $guardarHistoria->handle($alumno, $mat1, 'Promocion', 9.0, '2026-11-15');

    $this->postJson('/api/alumno/tramites', [
        'codigo' => 'titulo_en_tramite',
        'carrera_id' => $carrera->id,
    ])->assertUnprocessable();

    // Aprobamos 100% del plan -> ahora sí permite
    $guardarHistoria->handle($alumno, $mat2, 'Examen Final', 8.0, '2026-12-01');

    $tituloResp = $this->postJson('/api/alumno/tramites', [
        'codigo' => 'titulo_en_tramite',
        'carrera_id' => $carrera->id,
    ])->assertCreated();

    $tituloToken = (string) $tituloResp->json('data.public_token');
    $tituloTramite = TramiteAcademico::query()->where('public_token', $tituloToken)->firstOrFail();

    app(TramiteAcademicoService::class)->transicionarEstado(
        tramite: $tituloTramite,
        nuevoEstado: EstadoTramiteAcademico::Aprobado,
        actor: $preceptor,
        observaciones: 'Título en trámite verificado.',
    );

    $this->get("/api/alumno/tramites/{$tituloToken}/pdf")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('gestiona flujo completo de BEGU con observación, subsanación, exportación Excel y bloqueo IDOR', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    [$userA, $alumnoA] = crearAlumnoEnCarrera($carrera);
    [$userB] = crearAlumnoEnCarrera($carrera);

    Sanctum::actingAs($userA);

    $beguResp = $this->postJson('/api/alumno/tramites', [
        'codigo' => 'begu',
        'carrera_id' => $carrera->id,
        'datos_solicitud' => [
            'linea_transporte' => 'Santa Ana Línea 7',
            'tramo' => 'Alto Comedero - Centro',
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.estado', EstadoTramiteAcademico::Solicitado->value);

    $token = (string) $beguResp->json('data.public_token');
    $tramite = TramiteAcademico::query()->where('public_token', $token)->firstOrFail();

    // Anti-IDOR para alumno B
    Sanctum::actingAs($userB);
    $this->getJson("/api/alumno/tramites/{$token}")->assertNotFound();
    $this->patchJson("/api/alumno/tramites/{$token}/subsanar", [
        'datos_solicitud' => ['linea_transporte' => 'Hack'],
    ])->assertNotFound();
    $this->get("/api/alumno/tramites/{$token}/pdf")->assertNotFound();

    // Preceptor observa el BEGU
    $tramiteService = app(TramiteAcademicoService::class);
    $tramiteService->transicionarEstado(
        tramite: $tramite,
        nuevoEstado: EstadoTramiteAcademico::Observado,
        actor: $preceptor,
        observaciones: 'Especificar domicilio actualizado.',
    );

    // Alumno A subsana
    Sanctum::actingAs($userA);
    $this->patchJson("/api/alumno/tramites/{$token}/subsanar", [
        'datos_solicitud' => ['domicilio' => 'Av. Éxodo 999'],
        'comentario' => 'Domicilio corregido.',
    ])
        ->assertOk()
        ->assertJsonPath('data.estado', EstadoTramiteAcademico::EnRevision->value);

    // Exportación Excel BEGU
    $export = new TramitesBeguExport('begu');
    expect($export->collection())->toHaveCount(1);

    // Acción masiva Cargar en Plataforma
    $actualizados = $tramiteService->marcarCargadoEnPlataformaBegu(
        tramites: collect([$tramite->fresh()]),
        actor: $preceptor,
    );

    expect($actualizados)->toBe(1);
    expect($tramite->fresh()->estado)->toBe(EstadoTramiteAcademico::CargadoEnPlataforma);
    expect($userA->notifications()->count())->toBe(2);
});

it('procesa trámites arancelados con Checkout Pro y webhook HMAC idempotente', function (): void {
    config()->set('services.mercadopago.webhook_secret', 'tramite-secret');
    config()->set('services.mercadopago.webhook_tolerance_seconds', 300);
    config()->set('services.mercadopago.currency_id', 'ARS');

    $tipoPago = TipoTramite::query()->where('codigo', 'analitico_parcial')->firstOrFail();
    $tipoPago->update([
        'requiere_pago' => true,
        'monto' => 3500.00,
    ]);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    [$user, $alumno] = crearAlumnoEnCarrera($carrera);

    $gatewayMock = mock(MercadoPagoGateway::class);
    $gatewayMock->shouldReceive('createPreference')
        ->once()
        ->withArgs(fn (CreatePreferenceData $dto): bool => str_starts_with($dto->externalReference, 'tramite_') && abs($dto->amount - 3500.0) < 0.01)
        ->andReturn(new PreferenceResult(
            preferenceId: 'pref-tramite-123',
            checkoutUrl: 'https://mercadopago.com/checkout/pref-tramite-123',
        ));

    Sanctum::actingAs($user);

    $resp = $this->postJson('/api/alumno/tramites', [
        'codigo' => 'analitico_parcial',
        'carrera_id' => $carrera->id,
    ])
        ->assertCreated()
        ->assertJsonPath('data.estado', EstadoTramiteAcademico::PendientePago->value)
        ->assertJsonPath('data.pago_status', 'pending')
        ->assertJsonPath('data.checkout_url', 'https://mercadopago.com/checkout/pref-tramite-123');

    $token = (string) $resp->json('data.public_token');
    $ts = now()->timestamp;

    $gatewayMock->shouldReceive('getPayment')
        ->with('pay-mismatch')
        ->once()
        ->andReturn(new VerifiedPaymentData(
            paymentId: 'pay-mismatch',
            status: 'approved',
            statusDetail: 'accredited',
            externalReference: "tramite_{$token}",
            transactionAmount: 1000.00,
            currencyId: 'ARS',
        ));

    $this->postJson('/api/webhooks/mercadopago?data.id=pay-mismatch', [
        'type' => 'payment',
        'data' => ['id' => 'pay-mismatch'],
    ], [
        'x-request-id' => 'req-mismatch',
        'x-signature' => firmarWebhookTramite('pay-mismatch', 'req-mismatch', $ts, 'tramite-secret'),
    ])->assertOk()->assertJsonPath('status', 'payment_mismatch');

    $gatewayMock->shouldReceive('getPayment')
        ->with('pay-ok')
        ->twice()
        ->andReturn(new VerifiedPaymentData(
            paymentId: 'pay-ok',
            status: 'approved',
            statusDetail: 'accredited',
            externalReference: "tramite_{$token}",
            transactionAmount: 3500.00,
            currencyId: 'ARS',
        ));

    $this->postJson('/api/webhooks/mercadopago?data.id=pay-ok', [
        'type' => 'payment',
        'data' => ['id' => 'pay-ok'],
    ], [
        'x-request-id' => 'req-ok-1',
        'x-signature' => firmarWebhookTramite('pay-ok', 'req-ok-1', $ts, 'tramite-secret'),
    ])->assertOk()->assertJsonPath('status', 'approved');

    // Replay idempotente
    $this->postJson('/api/webhooks/mercadopago?data.id=pay-ok', [
        'type' => 'payment',
        'data' => ['id' => 'pay-ok'],
    ], [
        'x-request-id' => 'req-ok-2',
        'x-signature' => firmarWebhookTramite('pay-ok', 'req-ok-2', $ts, 'tramite-secret'),
    ])->assertOk()->assertJsonPath('status', 'already_approved');

    $tramite = TramiteAcademico::query()->where('public_token', $token)->firstOrFail();
    expect($tramite->estado)->toBe(EstadoTramiteAcademico::EnRevision)
        ->and($tramite->pago_status)->toBe('approved')
        ->and($tramite->payment_id)->toBe('pay-ok');
});

it('permite inscribirse a BEGU/BEGUP solo tildando sin formulario extra y registra al alumno en la nómina', function (): void {
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    [$user, $alumno] = crearAlumnoEnCarrera($carrera);

    Sanctum::actingAs($user);

    $this->postJson('/api/alumno/tramites', [
        'codigo' => 'begu',
        'carrera_id' => $carrera->id,
    ])
        ->assertCreated()
        ->assertJsonPath('data.estado', EstadoTramiteAcademico::Solicitado->value)
        ->assertJsonPath('data.datos_solicitud.dni', $alumno->dni);

    // Evita doble inscripción activa al mismo beneficio
    $this->postJson('/api/alumno/tramites', [
        'codigo' => 'begu',
        'carrera_id' => $carrera->id,
    ])->assertUnprocessable();

    $export = new TramitesBeguExport('begu');
    expect($export->collection())->toHaveCount(1);
});
