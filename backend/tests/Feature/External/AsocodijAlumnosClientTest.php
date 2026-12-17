<?php

use App\Services\External\AsocodijAlumnosClient;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

it('consulta alumnos paginados usando links.last cuando falta meta.last_page', function (): void {
    Http::preventStrayRequests();

    Http::fake([
        'https://asocodij.test/api/v1/alumnos?page=1&dni=37304881' => Http::response([
            'data' => [
                [
                    'id' => 21437,
                    'dni' => '37304881',
                    'nombre_completo' => 'SANCHEZ, ELIO AUGUSTO',
                    'email' => 'elio@ejemplo.com',
                    'inscripciones' => [],
                ],
            ],
            'links' => [
                'first' => 'https://asocodij.test/api/v1/alumnos?page=1',
                'last' => 'https://asocodij.test/api/v1/alumnos?page=410',
            ],
        ], 200),
    ]);

    $client = new AsocodijAlumnosClient(
        baseUrl: 'https://asocodij.test/api/v1',
        token: 'secret-token',
        timeout: 10,
        connectTimeout: 5,
        retryTimes: 3,
        retryBaseSleepMs: 100,
        pageDelayMs: 0,
    );

    $result = $client->fetchAlumnosPage(1, ['dni' => '37304881']);

    expect($result['current_page'])->toBe(1);
    expect($result['last_page'])->toBe(410);
    expect($result['data'])->toHaveCount(1);
    expect($result['data'][0]['dni'])->toBe('37304881');

    Http::assertSent(function (Request $request): bool {
        return $request->hasHeader('Authorization', 'Bearer secret-token')
            && $request->url() === 'https://asocodij.test/api/v1/alumnos?page=1&dni=37304881';
    });
});

it('reintenta ante 429 respetando Retry-After y ante 503 usando Sleep fake', function (): void {
    Http::preventStrayRequests();
    Sleep::fake();

    Http::fake([
        'https://asocodij.test/api/v1/alumnos?page=1' => Http::sequence()
            ->push(['message' => 'Too Many Attempts'], 429, ['Retry-After' => '2'])
            ->push(['message' => 'Service Unavailable'], 503)
            ->push([
                'data' => [
                    ['id' => 1, 'dni' => '40000001', 'nombre_completo' => 'PEREZ, JUAN', 'inscripciones' => []],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 1],
            ], 200),
    ]);

    $client = new AsocodijAlumnosClient(
        baseUrl: 'https://asocodij.test/api/v1',
        token: 'secret-token',
        timeout: 10,
        connectTimeout: 5,
        retryTimes: 4,
        retryBaseSleepMs: 500,
        pageDelayMs: 0,
    );

    $result = $client->fetchAlumnosPage(1);

    expect($result['data'])->toHaveCount(1);
    Sleep::assertSleptTimes(2);
});

it('no reintenta ante errores 401 no transitorios y normaliza nombres en fetchCarreras', function (): void {
    Http::preventStrayRequests();
    Sleep::fake();

    Http::fake([
        'https://asocodij.test/api/v1/alumnos?page=1' => Http::response(['message' => 'Unauthorized'], 401),
        'https://asocodij.test/api/v1/carreras' => Http::response([
            'data' => [
                ['id' => 44, 'nombre' => 'TEC. SUP. EN LABORATORIO DE ANÁLISIS CLÍNICOS '],
                ['id' => 23, 'nombre' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE'],
            ],
        ], 200),
    ]);

    $client = new AsocodijAlumnosClient(
        baseUrl: 'https://asocodij.test/api/v1',
        token: 'secret-token',
        timeout: 10,
        connectTimeout: 5,
        retryTimes: 3,
        retryBaseSleepMs: 500,
        pageDelayMs: 0,
    );

    expect(fn () => $client->fetchAlumnosPage(1))->toThrow(RequestException::class);
    Sleep::assertNeverSlept();

    $carreras = $client->fetchCarreras();
    expect($carreras)->toBe([
        ['id' => 44, 'nombre' => 'TEC. SUP. EN LABORATORIO DE ANÁLISIS CLÍNICOS'],
        ['id' => 23, 'nombre' => 'TEC. SUP. EN DESARROLLO DE SOFTWARE'],
    ]);
});
