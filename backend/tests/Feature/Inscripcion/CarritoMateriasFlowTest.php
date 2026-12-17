<?php

use App\Contracts\Pagos\MercadoPagoGateway;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\ConfiguracionAcademica;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Horario;
use App\Models\Materia;
use App\Models\MateriaCorrelativa;
use App\Models\OrdenInscripcionMateria;
use App\Models\PeriodoInscripcionMateria;
use App\Models\User;
use App\Services\Pagos\Dto\CreatePreferenceData;
use App\Services\Pagos\Dto\PreferenceResult;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\mock;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

function crearEscenarioCarrito(): array
{
    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $mod1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $mod2 = $plan->modulos()->where('orden', 2)->firstOrFail();

    $mat1Pendiente = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'anio' => 1, 'orden' => 1, 'nombre' => 'Inglés Técnico I']);
    $mat2A = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod2->id, 'anio' => 2, 'orden' => 1, 'nombre' => 'Base de Datos II']);
    $mat2Practica = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod2->id, 'anio' => 2, 'orden' => 2, 'nombre' => 'Práctica Profesionalizante II', 'es_practica_profesional' => true]);
    $mat2Bloqueada = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod2->id, 'anio' => 2, 'orden' => 3, 'nombre' => 'Arquitectura Avanzada']);

    MateriaCorrelativa::query()->create(['materia_id' => $mat2Bloqueada->id, 'correlativa_id' => $mat1Pendiente->id, 'condicion' => 'aprobada']);

    $curso2027 = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod2->id, 'ciclo_lectivo' => 2027, 'nombre' => '1º División']);
    $curso1_2027 = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $mod1->id, 'ciclo_lectivo' => 2027, 'nombre' => '1º División']);

    $clasePendiente = Clase::factory()->create(['curso_id' => $curso1_2027->id, 'materia_id' => $mat1Pendiente->id]);
    $clase2A = Clase::factory()->create(['curso_id' => $curso2027->id, 'materia_id' => $mat2A->id]);
    $clasePractica = Clase::factory()->create(['curso_id' => $curso2027->id, 'materia_id' => $mat2Practica->id]);

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $alumno = Alumno::factory()->create(['user_id' => $user->id]);

    $ac = AlumnoCarrera::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'cohorte' => 2026,
        'estado' => 'activo',
    ]);

    $alumnoCurso = AlumnoCurso::query()->create([
        'alumno_id' => $alumno->id,
        'alumno_carrera_id' => $ac->id,
        'curso_id' => $curso2027->id,
        'ciclo_lectivo' => 2027,
        'matricula_pagada' => true,
        'practica_profesional_pagada' => false,
    ]);

    $periodo = PeriodoInscripcionMateria::query()->create([
        'nombre' => 'Inscripción Ciclo 2027',
        'ciclo_lectivo' => 2027,
        'fecha_inicio' => '2026-11-01 00:00:00',
        'fecha_fin' => '2026-12-20 23:59:59',
        'monto' => 15000,
        'modo_cobro' => 'fijo_periodo',
        'exime_si_matricula_externa' => false,
        'activo' => true,
    ]);

    return compact('user', 'alumno', 'carrera', 'periodo', 'alumnoCurso', 'mat1Pendiente', 'mat2A', 'mat2Practica', 'mat2Bloqueada', 'clasePendiente', 'clase2A', 'clasePractica');
}

it('calcula materias disponibles usando ciclo_lectivo explícito y respetando matrícula ODIJ', function (): void {
    $this->travelTo(Carbon::parse('2026-11-15 10:00:00'));
    $data = crearEscenarioCarrito();

    Sanctum::actingAs($data['user']);

    $data['alumnoCurso']->update(['matricula_pagada' => false]);
    $this->getJson('/api/alumno/materias-disponibles?carrera_id='.$data['carrera']->id)
        ->assertOk()
        ->assertJsonPath('habilitado', false)
        ->assertJsonCount(0, 'materias');

    $data['alumnoCurso']->update(['matricula_pagada' => true]);

    $response = $this->getJson('/api/alumno/materias-disponibles?carrera_id='.$data['carrera']->id)
        ->assertOk()
        ->assertJsonPath('habilitado', true)
        ->assertJsonPath('periodo.ciclo_lectivo', 2027)
        ->assertJsonPath('practica_profesional_pagada', false)
        ->assertJsonCount(3, 'materias')
        ->assertJsonCount(1, 'materias_bloqueadas_correlativas');

    $materias = collect($response->json('materias'))->keyBy('materia_id');
    expect($materias[$data['mat1Pendiente']->id]['tipo_inscripcion'])->toBe('pendiente_anio_anterior');
    expect($materias[$data['mat2Practica']->id]['es_practica_profesional'])->toBeTrue();
    expect($materias[$data['mat2Practica']->id]['clases_disponibles'])->toHaveCount(1);
});

it('crea checkout idempotente en Mercado Pago, exime si ya pagó período fijo y bloquea choque horario configurable', function (): void {
    $this->travelTo(Carbon::parse('2026-11-15 10:00:00'));
    $data = crearEscenarioCarrito();

    Horario::query()->create([
        'clase_id' => $data['clase2A']->id,
        'dia_semana' => 'Lunes',
        'hora_inicio' => '18:00:00',
        'hora_fin' => '20:00:00',
    ]);
    Horario::query()->create([
        'clase_id' => $data['clasePractica']->id,
        'dia_semana' => 'Lunes',
        'hora_inicio' => '19:00:00',
        'hora_fin' => '21:00:00',
    ]);

    ConfiguracionAcademica::query()->create([
        'clave' => 'bloquear_choque_horario_materias',
        'valor' => ['value' => true],
    ]);

    Sanctum::actingAs($data['user']);

    mock(MercadoPagoGateway::class, function ($mock): void {
        $mock->shouldReceive('createPreference')
            ->once()
            ->withArgs(function (CreatePreferenceData $dto): bool {
                return str_starts_with($dto->externalReference, 'orden_materia_')
                    && $dto->amount === 15000.0
                    && $dto->currencyId === 'ARS';
            })
            ->andReturn(new PreferenceResult('pref-123', 'https://mp.test/checkout/pref-123'));
    });

    $this->postJson('/api/alumno/inscripciones-materias/checkout', [
        'carrera_id' => $data['carrera']->id,
        'items' => [
            ['materia_id' => $data['mat2A']->id, 'clase_id' => $data['clase2A']->id],
            ['materia_id' => $data['mat2Practica']->id, 'clase_id' => $data['clasePractica']->id],
        ],
    ])->assertUnprocessable();

    ConfiguracionAcademica::query()->where('clave', 'bloquear_choque_horario_materias')->update(['valor' => ['value' => false]]);

    $payload = [
        'carrera_id' => $data['carrera']->id,
        'items' => [
            ['materia_id' => $data['mat2A']->id, 'clase_id' => $data['clase2A']->id],
            ['materia_id' => $data['mat2Practica']->id, 'clase_id' => $data['clasePractica']->id],
        ],
    ];

    $first = $this->postJson('/api/alumno/inscripciones-materias/checkout', $payload)
        ->assertCreated()
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('monto', 15000)
        ->assertJsonPath('checkout_url', 'https://mp.test/checkout/pref-123');

    expect($first->json('choques_horarios'))->toHaveCount(1);

    $this->postJson('/api/alumno/inscripciones-materias/checkout', $payload)
        ->assertCreated()
        ->assertJsonPath('public_token', $first->json('public_token'));

    expect(OrdenInscripcionMateria::query()->count())->toBe(1);

    $orden = OrdenInscripcionMateria::query()->where('public_token', $first->json('public_token'))->firstOrFail();
    $orden->update(['status' => 'approved', 'paid_at' => now()]);

    $this->postJson('/api/alumno/inscripciones-materias/checkout', [
        'carrera_id' => $data['carrera']->id,
        'items' => [
            ['materia_id' => $data['mat1Pendiente']->id, 'clase_id' => $data['clasePendiente']->id],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('already_paid', true)
        ->assertJsonPath('exenta_pago', true)
        ->assertJsonPath('monto', 0);

    expect(Cursada::query()->whereBelongsTo($data['alumno'])->where('clase_id', $data['clasePendiente']->id)->exists())->toBeTrue();
});

it('aplica anti-IDOR en orden/comprobante y genera PDF escapando HTML', function (): void {
    $this->travelTo(Carbon::parse('2026-11-15 10:00:00'));
    $data = crearEscenarioCarrito();

    $data['alumno']->update(['apellido' => "O'Reilly <script>alert(1)</script>"]);

    $orden = OrdenInscripcionMateria::query()->create([
        'alumno_id' => $data['alumno']->id,
        'carrera_id' => $data['carrera']->id,
        'plan_estudio_id' => $data['carrera']->planesEstudio()->firstOrFail()->id,
        'periodo_inscripcion_id' => $data['periodo']->id,
        'ciclo_lectivo' => 2027,
        'monto' => 0,
        'currency_id' => 'ARS',
        'status' => 'pending',
    ]);
    $orden->items()->create([
        'materia_id' => $data['mat2A']->id,
        'clase_id' => $data['clase2A']->id,
        'es_recursada' => false,
        'tipo_inscripcion' => 'cursada',
    ]);

    $otroUser = User::factory()->create(['must_change_password' => false]);
    $otroUser->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    Alumno::factory()->create(['user_id' => $otroUser->id]);

    Sanctum::actingAs($otroUser);
    $this->getJson("/api/alumno/inscripciones-materias/ordenes/{$orden->public_token}")->assertNotFound();
    $this->get("/api/alumno/inscripciones-materias/ordenes/{$orden->public_token}/comprobante")->assertNotFound();

    Sanctum::actingAs($data['user']);
    $this->getJson("/api/alumno/inscripciones-materias/ordenes/{$orden->public_token}/comprobante")->assertUnprocessable();

    $orden->update(['status' => 'approved', 'paid_at' => now()]);

    $pdfResponse = $this->get("/api/alumno/inscripciones-materias/ordenes/{$orden->public_token}/comprobante")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF-');

    $html = view('pdf.comprobante-inscripcion-materias', ['orden' => $orden->fresh(['alumno', 'carrera', 'planEstudio', 'periodoInscripcion', 'items.materia', 'items.clase.curso'])])->render();
    expect($html)
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');
});
