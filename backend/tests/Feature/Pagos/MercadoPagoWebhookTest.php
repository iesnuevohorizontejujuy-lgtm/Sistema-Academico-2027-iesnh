<?php

use App\Contracts\Pagos\MercadoPagoGateway;
use App\Models\Alumno;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Materia;
use App\Models\OrdenInscripcionMateria;
use App\Models\PeriodoInscripcionMateria;
use App\Services\Pagos\Dto\VerifiedPaymentData;
use Database\Seeders\CarrerasOdijSeeder;

use function Pest\Laravel\mock;

beforeEach(function (): void {
    $this->seed(CarrerasOdijSeeder::class);
});

function firmarWebhookMp(string $dataId, string $requestId, int $ts, string $secret): string
{
    $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts};";
    $v1 = hash_hmac('sha256', $manifest, $secret);

    return "ts={$ts},v1={$v1}";
}

it('rechaza fail-closed (503) sin secreto y 401 con firma inválida o expirada', function (): void {
    config()->set('services.mercadopago.webhook_secret', '');

    $this->postJson('/api/webhooks/mercadopago?data.id=999', [
        'type' => 'payment',
        'data' => ['id' => '999'],
    ])->assertStatus(503);

    config()->set('services.mercadopago.webhook_secret', 'super-secret');
    config()->set('services.mercadopago.webhook_tolerance_seconds', 300);

    $this->postJson('/api/webhooks/mercadopago?data.id=999', [
        'type' => 'payment',
        'data' => ['id' => '999'],
    ], [
        'x-request-id' => 'req-1',
        'x-signature' => 'ts='.now()->timestamp.',v1=invalido',
    ])->assertUnauthorized();

    $expiredTs = now()->subMinutes(10)->timestamp;
    $this->postJson('/api/webhooks/mercadopago?data.id=999', [
        'type' => 'payment',
        'data' => ['id' => '999'],
    ], [
        'x-request-id' => 'req-1',
        'x-signature' => firmarWebhookMp('999', 'req-1', $expiredTs, 'super-secret'),
    ])->assertUnauthorized();

    $this->postJson('/api/webhooks/mercadopago', [
        'type' => 'merchant_order',
    ])->assertOk()->assertJsonPath('status', 'ignored');
});

it('detecta payment_mismatch y acredita cursadas idempotente al aprobarse el pago', function (): void {
    config()->set('services.mercadopago.webhook_secret', 'super-secret');
    config()->set('services.mercadopago.webhook_tolerance_seconds', 300);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $mat1 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);
    $mat2 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id]);
    $curso = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'ciclo_lectivo' => 2027]);
    $clase1 = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $mat1->id]);
    $clase2 = Clase::factory()->create(['curso_id' => $curso->id, 'materia_id' => $mat2->id]);
    $alumno = Alumno::factory()->create();
    $periodo = PeriodoInscripcionMateria::query()->create([
        'nombre' => 'Período 2027',
        'ciclo_lectivo' => 2027,
        'fecha_inicio' => now()->subDay(),
        'fecha_fin' => now()->addDay(),
        'monto' => 12000,
        'modo_cobro' => 'fijo_periodo',
        'activo' => true,
    ]);

    $orden = OrdenInscripcionMateria::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'periodo_inscripcion_id' => $periodo->id,
        'ciclo_lectivo' => 2027,
        'monto' => 12000,
        'currency_id' => 'ARS',
        'status' => 'pending',
    ]);
    $item1 = $orden->items()->create(['materia_id' => $mat1->id, 'clase_id' => $clase1->id, 'es_recursada' => false, 'tipo_inscripcion' => 'cursada']);
    $item2 = $orden->items()->create(['materia_id' => $mat2->id, 'clase_id' => $clase2->id, 'es_recursada' => true, 'tipo_inscripcion' => 'recursada']);

    mock(MercadoPagoGateway::class, function ($mock) use ($orden): void {
        $mock->shouldReceive('getPayment')
            ->with('5551')
            ->once()
            ->andReturn(new VerifiedPaymentData(
                paymentId: '5551',
                status: 'approved',
                statusDetail: 'accredited',
                externalReference: "orden_materia_{$orden->public_token}",
                transactionAmount: 100.0,
                currencyId: 'ARS',
            ));

        $mock->shouldReceive('getPayment')
            ->with('5552')
            ->twice()
            ->andReturn(new VerifiedPaymentData(
                paymentId: '5552',
                status: 'approved',
                statusDetail: 'accredited',
                externalReference: "orden_materia_{$orden->public_token}",
                transactionAmount: 12000.0,
                currencyId: 'ARS',
            ));
    });

    $ts = now()->timestamp;

    $this->postJson('/api/webhooks/mercadopago?data.id=5551', [
        'type' => 'payment',
        'data' => ['id' => '5551'],
    ], [
        'x-request-id' => 'req-mismatch',
        'x-signature' => firmarWebhookMp('5551', 'req-mismatch', $ts, 'super-secret'),
    ])->assertOk()->assertJsonPath('status', 'payment_mismatch');

    expect($orden->fresh()->status)->toBe('payment_mismatch');
    expect(Cursada::query()->count())->toBe(0);

    $this->postJson('/api/webhooks/mercadopago?data.id=5552', [
        'type' => 'payment',
        'data' => ['id' => '5552'],
    ], [
        'x-request-id' => 'req-ok-1',
        'x-signature' => firmarWebhookMp('5552', 'req-ok-1', $ts, 'super-secret'),
    ])->assertOk()->assertJsonPath('status', 'approved');

    $this->postJson('/api/webhooks/mercadopago?data.id=5552', [
        'type' => 'payment',
        'data' => ['id' => '5552'],
    ], [
        'x-request-id' => 'req-ok-2',
        'x-signature' => firmarWebhookMp('5552', 'req-ok-2', $ts, 'super-secret'),
    ])->assertOk()->assertJsonPath('status', 'already_approved');

    expect($orden->fresh()->status)->toBe('approved');
    expect(Cursada::query()->whereBelongsTo($alumno)->count())->toBe(2);
    expect($item1->fresh()->cursada_id)->not->toBeNull();
    expect($item2->fresh()->cursada->es_recursada)->toBeTrue();
});
