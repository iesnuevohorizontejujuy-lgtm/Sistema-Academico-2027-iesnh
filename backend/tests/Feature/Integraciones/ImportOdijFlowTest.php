<?php

use App\Actions\Integraciones\ProgramarSincronizacionOdijAction;
use App\Filament\Pages\MonitorSincronizacionOdij;
use App\Filament\Resources\Alumnos\Pages\BuscarAlumnoOdij;
use App\Filament\Resources\OdijCarreraEquivalencias\Pages\CreateOdijCarreraEquivalencia;
use App\Filament\Resources\OdijCarreraEquivalencias\Pages\ListOdijCarreraEquivalencias;
use App\Jobs\SincronizarAlumnosOdijJob;
use App\Models\Alumno;
use App\Models\Carrera;
use App\Models\OdijCarreraEquivalencia;
use App\Models\OdijSincronizacion;
use App\Models\OdijSincronizacionEvento;
use App\Models\User;
use App\Services\External\OdijAlumnoImportService;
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

it('busca alumnos de ODIJ con búsqueda general y pagina sin importarlos', function (string $termino): void {
    $this->actingAs(User::factory()->create()->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN));
    config()->set('services.asocodij.base_url', 'https://asocodij.test/api/v1');
    config()->set('services.asocodij.token', 'test-token');
    Http::preventStrayRequests();
    Http::fake(function ($request) use ($termino) {
        if (isset($request['search'])) {
            expect($request['search'])->toBe($termino);
        }

        $pagina = (int) $request['page'];

        return Http::response([
            'data' => [[
                'dni' => $pagina === 1 ? '40111222' : '40999888',
                'nombre_completo' => $pagina === 1 ? 'PRUEBA, ANA' : 'PRUEBA, LUIS',
                'inscripciones' => [['carrera' => 'Software', 'curso' => '2° Año', 'periodo' => '2026']],
            ]],
            'current_page' => $pagina,
            'last_page' => 2,
            'total' => 2,
        ]);
    });

    $local = Alumno::factory()->create(['dni' => '40111222']);
    $cantidadInicial = Alumno::query()->count();

    Livewire::test(BuscarAlumnoOdij::class)
        ->assertSee('Alumnos de ODIJ')
        ->assertSee('PRUEBA, ANA')
        ->set('termino', $termino)
        ->call('buscar')
        ->assertSee('PRUEBA, ANA')
        ->assertSee('Software')
        ->assertSee('Ver ficha')
        ->assertSee((string) $local->id)
        ->assertSet('total', 2)
        ->call('cambiarPagina', 2)
        ->assertSee('PRUEBA, LUIS')
        ->assertSee('No registrado')
        ->assertDontSee('PRUEBA, ANA');

    expect(Alumno::query()->count())->toBe($cantidadInicial);
    Http::assertSentCount(3);
    Http::assertSent(fn ($request): bool => ! isset($request['search']) && (int) $request['page'] === 1);
})->with(['40111222', 'Ana', 'Prueba']);

it('amplía la búsqueda al último término y mantiene ese filtro al paginar', function (): void {
    $this->actingAs(User::factory()->create()->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN));
    config()->set('services.asocodij.base_url', 'https://asocodij.test/api/v1');
    config()->set('services.asocodij.token', 'test-token');
    Http::preventStrayRequests();
    Http::fake(function ($request) {
        $termino = $request['search'] ?? '';
        $pagina = (int) $request['page'];

        return Http::response([
            'data' => $termino === 'Nicolas Velasquez' ? [] : [[
                'dni' => $pagina === 1 ? '40111222' : '40999888',
                'nombre_completo' => $pagina === 1 ? 'VELASQUEZ, NICOLAS' : 'VELASQUEZ, ANA',
                'inscripciones' => [],
            ]],
            'current_page' => $pagina,
            'last_page' => $termino === 'Velasquez' ? 2 : 1,
            'total' => $termino === 'Velasquez' ? 2 : 0,
        ]);
    });

    Livewire::test(BuscarAlumnoOdij::class)
        ->set('termino', 'Nicolas Velasquez')
        ->call('buscar')
        ->assertSee('VELASQUEZ, NICOLAS')
        ->assertSee('Mostramos los resultados para')
        ->call('cambiarPagina', 2)
        ->assertSee('VELASQUEZ, ANA');

    Http::assertSentCount(4);
    Http::assertSent(fn ($request): bool => ($request['search'] ?? null) === 'Velasquez' && (int) ($request['page'] ?? 0) === 2);
});

it('restringe la búsqueda de ODIJ y muestra un error si la API no responde', function (): void {
    $usuario = User::factory()->create()->givePermissionTo('alumnos.view');
    $this->actingAs($usuario);
    Livewire::test(BuscarAlumnoOdij::class)->assertForbidden();

    $this->actingAs(User::factory()->create()->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN));
    config()->set('services.asocodij.base_url', 'https://asocodij.test/api/v1');
    config()->set('services.asocodij.token', 'test-token');
    Http::fake(['https://asocodij.test/*' => Http::response([], 401)]);

    Livewire::test(BuscarAlumnoOdij::class)
        ->set('termino', 'Ana')
        ->call('buscar')
        ->assertSee('No se pudo consultar ODIJ');
});

it('informa el avance por página durante una simulación sin guardar alumnos', function (): void {
    config()->set('services.asocodij.base_url', 'https://asocodij.test/api/v1');
    config()->set('services.asocodij.token', 'test-token');
    config()->set('services.asocodij.page_delay_ms', 0);

    Http::preventStrayRequests();
    Http::fake([
        'https://asocodij.test/api/v1/alumnos?page=1' => Http::response([
            'data' => [],
            'meta' => ['current_page' => 1, 'last_page' => 2],
        ]),
        'https://asocodij.test/api/v1/alumnos?page=2' => Http::response([
            'data' => [],
            'meta' => ['current_page' => 2, 'last_page' => 2],
        ]),
    ]);

    $avance = [];
    $cantidadInicial = Alumno::query()->count();
    $resultado = app(OdijAlumnoImportService::class)->importar(
        dryRun: true,
        progreso: function (int $pagina, int $total) use (&$avance): void {
            $avance[] = [$pagina, $total];
        },
    );

    expect($avance)->toBe([[0, 2], [1, 2], [2, 2]])
        ->and($resultado['paginas_procesadas'])->toBe(2)
        ->and(Alumno::query()->count())->toBe($cantidadInicial);
});

it('ejecuta comando sga:import-odij recorriendo múltiples páginas y registrando advertencias', function (): void {
    config()->set('services.asocodij.base_url', 'https://asocodij.test/api/v1');
    config()->set('services.asocodij.token', 'test-token');
    config()->set('services.asocodij.page_delay_ms', 10000);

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

it('envía los filtros de búsqueda del comando a ODIJ sin recorrer el catálogo', function (string $filter, string $term): void {
    config()->set('services.asocodij.base_url', 'https://asocodij.test/api/v1');
    config()->set('services.asocodij.token', 'test-token');

    Http::preventStrayRequests();
    Http::fake([
        'https://asocodij.test/api/v1/alumnos?page=1&'.$filter.'='.rawurlencode($term) => Http::response([
            'data' => [],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 0],
        ]),
    ]);

    $this->artisan('sga:import-odij', [
        '--'.$filter => $term,
        '--periodo-desde' => '2024',
        '--periodo-hasta' => '2026',
        '--dry-run' => true,
    ])->assertSuccessful();

    Http::assertSentCount(1);
})->with([
    ['nombre', 'Sofia'],
    ['search', 'Alonso'],
]);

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
