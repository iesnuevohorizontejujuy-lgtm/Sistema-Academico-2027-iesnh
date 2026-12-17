<?php

use App\Actions\Integraciones\ProgramarSincronizacionOdijAction;
use App\Filament\Pages\MonitorSincronizacionOdij;
use App\Filament\Resources\OdijCarreraEquivalencias\Pages\CreateOdijCarreraEquivalencia;
use App\Filament\Resources\OdijCarreraEquivalencias\Pages\ListOdijCarreraEquivalencias;
use App\Jobs\SincronizarAlumnosOdijJob;
use App\Models\Alumno;
use App\Models\Carrera;
use App\Models\OdijCarreraEquivalencia;
use App\Models\OdijSincronizacion;
use App\Models\OdijSincronizacionEvento;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Database\Seeders\CarrerasOdijSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed([
        BackendAccessSeeder::class,
        CarrerasOdijSeeder::class,
    ]);
});

it('ejecuta comando sga:import-odij recorriendo múltiples páginas y registrando advertencias', function (): void {
    config()->set('services.asocodij.base_url', 'https://asocodij.test/api/v1');
    config()->set('services.asocodij.token', 'test-token');
    config()->set('services.asocodij.page_delay_ms', 10);

    Http::preventStrayRequests();
    Sleep::fake();

    Http::fake([
        'https://asocodij.test/api/v1/carreras' => Http::response([
            'data' => [
                ['id' => 23, 'nombre' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE'],
            ],
        ], 200),
        'https://asocodij.test/api/v1/alumnos?page=1' => Http::response([
            'data' => [
                [
                    'id' => 1001,
                    'dni' => '41000001',
                    'nombre_completo' => 'ALONSO, SOFIA',
                    'email' => 'sofia@iesnh.edu.ar',
                    'inscripciones' => [
                        [
                            'id' => 5001,
                            'periodo' => '2026',
                            'curso' => '1º AÑO',
                            'division' => '1º DIVISIÓN',
                            'carrera' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE',
                            'turno' => 'TARDE',
                            'matricula' => true,
                        ],
                    ],
                ],
            ],
            'meta' => ['current_page' => 1, 'last_page' => 2, 'total' => 2],
        ], 200),
        'https://asocodij.test/api/v1/alumnos?page=2' => Http::response([
            'data' => [
                [
                    'id' => 1002,
                    'dni' => '41000002',
                    'nombre_completo' => 'BRITO, LUCAS',
                    'email' => null,
                    'inscripciones' => [
                        [
                            'id' => 5002,
                            'periodo' => '2026',
                            'curso' => '3º AÑO',
                            'division' => '1º DIVISIÓN',
                            'carrera' => 'CARRERA INEXISTENTE',
                            'turno' => 'NOCHE',
                            'matricula' => true,
                        ],
                    ],
                ],
            ],
            'meta' => ['current_page' => 2, 'last_page' => 2, 'total' => 2],
        ], 200),
    ]);

    $this->artisan('sga:import-odij --sync-carreras')
        ->assertSuccessful();

    expect(Alumno::query()->where('dni', '41000001')->exists())->toBeTrue();
    expect(Alumno::query()->where('dni', '41000002')->exists())->toBeFalse();
    Sleep::assertSleptTimes(1);
});

it('programa y ejecuta SincronizarAlumnosOdijJob con seguimiento y manejo de fallos', function (): void {
    Queue::fake([SincronizarAlumnosOdijJob::class]);

    $superadmin = User::query()->where('userName', 'superadmin')->firstOrFail();
    $sync = app(ProgramarSincronizacionOdijAction::class)->handle(['dni' => '41000001'], $superadmin, 'puntual_dni');

    Queue::assertPushed(SincronizarAlumnosOdijJob::class, function (SincronizarAlumnosOdijJob $job) use ($sync): bool {
        return $job->sincronizacionId === $sync->id;
    });

    config()->set('services.asocodij.base_url', 'https://asocodij.test/api/v1');
    config()->set('services.asocodij.token', 'test-token');
    config()->set('services.asocodij.page_delay_ms', 0);

    Http::preventStrayRequests();
    Http::fake([
        'https://asocodij.test/api/v1/alumnos?page=1&dni=41000001' => Http::response([
            'data' => [
                [
                    'id' => 1001,
                    'dni' => '41000001',
                    'nombre_completo' => 'ALONSO, SOFIA',
                    'email' => 'sofia@iesnh.edu.ar',
                    'inscripciones' => [
                        [
                            'id' => 5001,
                            'periodo' => '2026',
                            'curso' => '2º AÑO',
                            'division' => '1º DIVISIÓN',
                            'carrera' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE',
                            'turno' => 'TARDE',
                            'matricula' => true,
                        ],
                    ],
                ],
            ],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1],
        ], 200),
    ]);

    app()->call([new SincronizarAlumnosOdijJob($sync->id), 'handle']);

    $sync->refresh();
    expect($sync->estado)->toBe('completado');
    expect($sync->progreso_actual)->toBe(1);
    expect($sync->progreso_total)->toBe(1);
    expect($sync->estadisticas['creados'])->toBe(1);

    $syncFallida = OdijSincronizacion::query()->create([
        'origen' => 'api_odij',
        'tipo_operacion' => 'masiva',
        'estado' => 'procesando',
    ]);

    (new SincronizarAlumnosOdijJob($syncFallida->id))->failed(new RuntimeException('Timeout ODIJ'));

    $syncFallida->refresh();
    expect($syncFallida->estado)->toBe('fallido');
    expect(OdijSincronizacionEvento::query()->where('sincronizacion_id', $syncFallida->id)->where('nivel', 'error')->exists())->toBeTrue();
});

it('permite a superadmin y preceptor usar el monitor ODIJ y restringe creación de equivalencias', function (): void {
    Queue::fake([SincronizarAlumnosOdijJob::class]);

    $superadmin = User::query()->where('userName', 'superadmin')->firstOrFail();
    $this->actingAs($superadmin);

    Livewire::test(MonitorSincronizacionOdij::class)
        ->assertOk()
        ->callAction('programarSincronizacion', [
            'dni' => '46255825',
            'periodo_desde' => 2025,
            'periodo_hasta' => 2027,
            'sync_carreras' => false,
        ])
        ->assertHasNoActionErrors();

    Queue::assertPushed(SincronizarAlumnosOdijJob::class);

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();

    Livewire::test(ListOdijCarreraEquivalencias::class)->assertOk();
    Livewire::test(CreateOdijCarreraEquivalencia::class)
        ->fillForm([
            'carrera_id' => $carrera->id,
            'plan_estudio_id' => $plan->id,
            'codigo_externo' => '23',
            'nombre_externo' => 'TEC. SUP. DESARROLLO SOFTWARE',
            'clave_externa' => 'tecnicatura superior desarrollo software',
            'periodo_desde' => 2025,
            'periodo_hasta' => 2027,
            'activa' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(OdijCarreraEquivalencia::query()->where('codigo_externo', '23')->exists())->toBeTrue();

    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    Livewire::test(MonitorSincronizacionOdij::class)->assertOk();
    Livewire::test(ListOdijCarreraEquivalencias::class)->assertOk();
    Livewire::test(CreateOdijCarreraEquivalencia::class)->assertForbidden();

    $alumno = User::factory()->create();
    $alumno->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    $this->actingAs($alumno);

    expect(MonitorSincronizacionOdij::canAccess())->toBeFalse();
});
