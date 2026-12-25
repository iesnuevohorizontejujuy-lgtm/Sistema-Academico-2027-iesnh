<?php

use App\Contracts\Pagos\MercadoPagoGateway;
use App\Enums\LlamadoExamen;
use App\Enums\RegimenAprobacion;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\Analitico;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\ConvocatoriaExamen;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\FichaPermisoExamen;
use App\Models\InscripcionMesa;
use App\Models\Materia;
use App\Models\MateriaCorrelativa;
use App\Models\MesaExamen;
use App\Models\User;
use App\Services\Pagos\Dto\CreatePreferenceData;
use App\Services\Pagos\Dto\PreferenceResult;
use App\Services\Pagos\Dto\VerifiedPaymentData;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\mock;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

function crearEscenarioMesas(bool $permiteMultiplesLlamados = true, string $modoCobro = 'fijo_ficha'): array
{
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $mod2 = $plan->modulos()->where('orden', 2)->firstOrFail();

    $mat1Aprobada = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'anio' => 1, 'nombre' => 'Matemática I']);
    $matRegular = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'anio' => 1, 'nombre' => 'Programación I', 'regimen_aprobacion' => RegimenAprobacion::PromocionExamenFinal]);
    $matLibre = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod2->id, 'anio' => 2, 'nombre' => 'Base de Datos', 'regimen_aprobacion' => RegimenAprobacion::ExamenFinal]);
    $matPromocionalLibre = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod2->id, 'anio' => 2, 'nombre' => 'Práctica I', 'regimen_aprobacion' => RegimenAprobacion::Promocional]);
    $matBloqueada = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod2->id, 'anio' => 2, 'nombre' => 'Programación II']);

    MateriaCorrelativa::query()->create(['materia_id' => $matBloqueada->id, 'correlativa_id' => $matRegular->id, 'condicion' => 'regular']);

    $curso1 = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'ciclo_lectivo' => 2026]);
    $claseRegular = Clase::factory()->create(['curso_id' => $curso1->id, 'materia_id' => $matRegular->id]);
    $claseLibre = Clase::factory()->create(['curso_id' => $curso1->id, 'materia_id' => $matLibre->id]);
    $claseProm = Clase::factory()->create(['curso_id' => $curso1->id, 'materia_id' => $matPromocionalLibre->id]);

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $alumno = Alumno::factory()->create(['user_id' => $user->id]);
    AlumnoCarrera::query()->create(['alumno_id' => $alumno->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'cohorte' => 2026, 'estado' => 'activo']);

    Analitico::query()->create(['alumno_id' => $alumno->id, 'carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'materia_id' => $mat1Aprobada->id, 'condicion_final' => 'Promocion', 'nota_final' => 8]);
    Cursada::query()->create(['alumno_id' => $alumno->id, 'clase_id' => $claseRegular->id, 'ciclo_lectivo' => 2026, 'estado' => 'regularizado']);
    Cursada::query()->create(['alumno_id' => $alumno->id, 'clase_id' => $claseLibre->id, 'ciclo_lectivo' => 2026, 'estado' => 'libre']);
    Cursada::query()->create(['alumno_id' => $alumno->id, 'clase_id' => $claseProm->id, 'ciclo_lectivo' => 2026, 'estado' => 'libre']);
    Cursada::query()->create(['alumno_id' => $alumno->id, 'clase_id' => Clase::factory()->create(['curso_id' => $curso1->id, 'materia_id' => $matBloqueada->id])->id, 'ciclo_lectivo' => 2026, 'estado' => 'regularizado']);

    $convocatoria = ConvocatoriaExamen::query()->create([
        'nombre' => 'Turno Diciembre 2026',
        'fecha_inicio' => now()->subDay(),
        'fecha_fin' => now()->addDays(15),
        'monto' => 5000,
        'modo_cobro' => $modoCobro,
        'cantidad_llamados' => 2,
        'permite_multiples_llamados_misma_materia' => $permiteMultiplesLlamados,
        'permite_libre_sin_cursada' => false,
        'max_materias_por_ficha' => 8,
        'habilitado' => true,
    ]);

    $mesaReg1 = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $matRegular->id,
        'fecha' => now()->addDays(5)->toDateString(),
        'hora' => '18:00',
        'fecha_limite_inscripcion' => now()->addDays(4),
        'llamado' => LlamadoExamen::PrimerLlamado,
        'turno' => 'Tarde',
        'ciclo_lectivo' => 2026,
        'estado' => 'abierta',
    ]);
    $mesaReg2 = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $matRegular->id,
        'fecha' => now()->addDays(12)->toDateString(),
        'hora' => '18:00',
        'fecha_limite_inscripcion' => now()->addDays(11),
        'llamado' => LlamadoExamen::SegundoLlamado,
        'turno' => 'Tarde',
        'ciclo_lectivo' => 2026,
        'estado' => 'abierta',
    ]);
    $mesaLibre2 = MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $matLibre->id,
        'fecha' => now()->addDays(10)->toDateString(),
        'hora' => '19:00',
        'fecha_limite_inscripcion' => now()->addDays(9),
        'llamado' => LlamadoExamen::SegundoLlamado,
        'turno' => 'Noche',
        'ciclo_lectivo' => 2026,
        'estado' => 'abierta',
    ]);
    MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $matPromocionalLibre->id,
        'fecha' => now()->addDays(8)->toDateString(),
        'llamado' => LlamadoExamen::PrimerLlamado,
        'ciclo_lectivo' => 2026,
        'estado' => 'abierta',
    ]);
    MesaExamen::query()->create([
        'convocatoria_id' => $convocatoria->id,
        'materia_id' => $matBloqueada->id,
        'fecha' => now()->addDays(9)->toDateString(),
        'llamado' => LlamadoExamen::PrimerLlamado,
        'ciclo_lectivo' => 2026,
        'estado' => 'abierta',
    ]);

    return compact('user', 'alumno', 'carrera', 'convocatoria', 'matRegular', 'matLibre', 'mesaReg1', 'mesaReg2', 'mesaLibre2');
}

it('calcula elegibilidad de mesas por plan, correlativas para rendir y condición regular vs libre', function (): void {
    $data = crearEscenarioMesas();

    Sanctum::actingAs($data['user']);

    $response = $this->getJson('/api/alumno/mesas-disponibles?carrera_id='.$data['carrera']->id)
        ->assertOk()
        ->assertJsonPath('habilitado', true)
        ->assertJsonCount(2, 'materias')
        ->assertJsonCount(1, 'materias_bloqueadas_correlativas');

    $materias = collect($response->json('materias'))->keyBy('materia_id');
    expect($materias[$data['matRegular']->id]['condicion'])->toBe('regular');
    expect($materias[$data['matRegular']->id]['mesas'])->toHaveCount(2);
    expect($materias[$data['matLibre']->id]['condicion'])->toBe('libre');
    expect($materias[$data['matLibre']->id]['mesas'])->toHaveCount(1);
});

it('crea carrito multi-mesa mezclando llamados, bloquea múltiples llamados si aplica y acredita vía webhook MP', function (): void {
    config()->set('services.mercadopago.webhook_secret', 'secret-mesas');
    config()->set('services.mercadopago.webhook_tolerance_seconds', 300);

    $dataRestringida = crearEscenarioMesas(permiteMultiplesLlamados: false, modoCobro: 'por_mesa');
    Sanctum::actingAs($dataRestringida['user']);

    mock(MercadoPagoGateway::class, function ($mock): void {
        $mock->shouldReceive('createPreference')
            ->once()
            ->withArgs(fn (CreatePreferenceData $dto): bool => str_starts_with($dto->externalReference, 'permiso_') && $dto->amount === 10000.0)
            ->andReturn(new PreferenceResult('pref-mesa-1', 'https://mp.test/checkout/pref-mesa-1'));

        $mock->shouldReceive('getPayment')
            ->with('77001')
            ->once()
            ->andReturnUsing(fn (): VerifiedPaymentData => new VerifiedPaymentData(
                paymentId: '77001',
                status: 'approved',
                statusDetail: 'accredited',
                externalReference: 'permiso_'.FichaPermisoExamen::query()->latest('id')->firstOrFail()->public_token,
                transactionAmount: 10000.0,
                currencyId: 'ARS',
            ));
    });

    $this->postJson('/api/alumno/mesas/checkout', [
        'carrera_id' => $dataRestringida['carrera']->id,
        'mesa_examen_ids' => [$dataRestringida['mesaReg1']->id, $dataRestringida['mesaReg2']->id],
    ])->assertUnprocessable();

    $checkout = $this->postJson('/api/alumno/mesas/checkout', [
        'carrera_id' => $dataRestringida['carrera']->id,
        'mesa_examen_ids' => [$dataRestringida['mesaReg1']->id, $dataRestringida['mesaLibre2']->id],
    ])
        ->assertCreated()
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('monto', 10000);

    $publicToken = $checkout->json('public_token');
    $ficha = FichaPermisoExamen::query()->where('public_token', $publicToken)->firstOrFail();
    expect($ficha->llamado)->toBeNull();
    expect($ficha->items()->count())->toBe(2);

    $ts = now()->timestamp;
    $manifest = "id:77001;request-id:req-mesa;ts:{$ts};";
    $v1 = hash_hmac('sha256', $manifest, 'secret-mesas');

    $this->postJson('/api/webhooks/mercadopago?data.id=77001', [
        'type' => 'payment',
        'data' => ['id' => '77001'],
    ], [
        'x-request-id' => 'req-mesa',
        'x-signature' => "ts={$ts},v1={$v1}",
    ])->assertOk()->assertJsonPath('status', 'approved');

    expect(InscripcionMesa::query()->where('ficha_permiso_examen_id', $ficha->id)->count())->toBe(2);

    $this->getJson("/api/alumno/mesas/permisos/{$publicToken}")
        ->assertOk()
        ->assertJsonPath('can_download', true);

    $this->getJson('/api/alumno/mesas/inscripciones')
        ->assertOk()
        ->assertJsonCount(2, 'inscripciones')
        ->assertJsonCount(1, 'fichas');
});

it('aplica anti-IDOR en permisos y genera PDF doble talón paginado escapando XSS', function (): void {
    $data = crearEscenarioMesas();

    $ficha = FichaPermisoExamen::query()->create([
        'alumno_id' => $data['alumno']->id,
        'carrera_id' => $data['carrera']->id,
        'plan_estudio_id' => $data['carrera']->planesEstudio()->firstOrFail()->id,
        'convocatoria_id' => $data['convocatoria']->id,
        'turno' => 'Tarde',
        'llamado' => null,
        'apellido' => "Perez <script>alert('xss')</script>",
        'nombres' => 'Juan',
        'dni' => $data['alumno']->dni,
        'fecha' => now()->toDateString(),
        'materias' => collect(range(1, 10))->map(static fn (int $i): array => [
            'materia' => "Materia {$i}",
            'condicion' => 'regular',
            'llamado' => '1er Llamado',
            'fecha' => '2026-12-20',
        ])->all(),
        'monto' => 5000,
        'currency_id' => 'ARS',
        'status' => 'approved',
        'paid_at' => now(),
    ]);

    $otroUser = User::factory()->create(['must_change_password' => false]);
    $otroUser->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    Alumno::factory()->create(['user_id' => $otroUser->id]);

    Sanctum::actingAs($otroUser);
    $this->getJson("/api/alumno/mesas/permisos/{$ficha->public_token}")->assertNotFound();
    $this->get("/api/alumno/mesas/permisos/{$ficha->public_token}/comprobante")->assertNotFound();

    Sanctum::actingAs($data['user']);
    $pdfResponse = $this->get("/api/alumno/mesas/permisos/{$ficha->public_token}/comprobante")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF-');

    $html = view('pdf.ficha-permiso-examen', [
        'ficha' => $ficha->fresh(['carrera', 'planEstudio', 'convocatoria']),
        'paginas' => array_chunk($ficha->materias, 8),
    ])->render();

    expect($html)
        ->toContain('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;')
        ->toContain('Pág. 2/2')
        ->not->toContain("<script>alert('xss')</script>");
});

it('cobra arancel fijo de $5.000 hasta 8 materias, oculta el otro llamado una vez inscripto y limita el máximo', function (): void {
    $data = crearEscenarioMesas(permiteMultiplesLlamados: false, modoCobro: 'fijo_ficha');
    Sanctum::actingAs($data['user']);

    mock(MercadoPagoGateway::class, function ($mock): void {
        $mock->shouldReceive('createPreference')
            ->once()
            ->withArgs(fn (CreatePreferenceData $dto): bool => abs($dto->amount - 5000.0) < 0.01)
            ->andReturn(new PreferenceResult('pref-fijo-5000', 'https://mp.test/checkout/pref-fijo-5000'));
    });

    // Selecciona 2 materias (1er llamado de Programación I + 2do llamado de Base de Datos) -> paga $5.000 fijos
    $primeraRespuesta = $this->postJson('/api/alumno/mesas/checkout', [
        'carrera_id' => $data['carrera']->id,
        'mesa_examen_ids' => [$data['mesaReg1']->id, $data['mesaLibre2']->id],
    ])
        ->assertCreated()
        ->assertJsonPath('monto', 5000);

    // Si el alumno sale de Mercado Pago y reintenta el mismo carrito, reutiliza idempotentemente la ficha pendiente sin duplicar preferencia MP
    $this->postJson('/api/alumno/mesas/checkout', [
        'carrera_id' => $data['carrera']->id,
        'mesa_examen_ids' => [$data['mesaLibre2']->id, $data['mesaReg1']->id],
    ])
        ->assertCreated()
        ->assertJsonPath('public_token', $primeraRespuesta->json('public_token'))
        ->assertJsonPath('checkout_url', 'https://mp.test/checkout/pref-fijo-5000')
        ->assertJsonPath('monto', 5000);

    expect(FichaPermisoExamen::query()->whereBelongsTo($data['alumno'])->count())->toBe(1);

    // Una vez elegida Programación I en 1er llamado, el 2do llamado deja de figurar como disponible
    $this->getJson('/api/alumno/mesas-disponibles?carrera_id='.$data['carrera']->id)
        ->assertOk()
        ->assertJsonPath('convocatoria.inscriptas_en_convocatoria', 2)
        ->assertJsonCount(0, 'materias');

    // En /inscripciones aparece la ficha pendiente con convocatoria, materias y checkout_url para reintentar
    $this->getJson('/api/alumno/mesas/inscripciones')
        ->assertOk()
        ->assertJsonPath('fichas.0.status', 'pending')
        ->assertJsonPath('fichas.0.convocatoria.nombre', 'Turno Diciembre 2026')
        ->assertJsonCount(2, 'fichas.0.items');
});
