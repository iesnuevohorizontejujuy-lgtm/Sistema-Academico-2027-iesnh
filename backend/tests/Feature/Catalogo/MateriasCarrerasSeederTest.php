<?php

use App\Enums\CondicionCorrelativa;
use App\Enums\RegimenMateria;
use App\Models\Carrera;
use App\Models\Materia;
use App\Models\MateriaCorrelativa;
use Database\Seeders\CarrerasOdijSeeder;
use Database\Seeders\MateriasCarrerasSeeder;

it('siembra idempotente las 449 materias y 662 correlativas de las 19 carreras desde producción', function (): void {
    $this->seed([
        CarrerasOdijSeeder::class,
        MateriasCarrerasSeeder::class,
    ]);

    // Re-ejecución idempotente
    $this->seed(MateriasCarrerasSeeder::class);

    expect(Carrera::query()->count())->toBe(19)
        ->and(Materia::query()->count())->toBe(449)
        ->and(MateriaCorrelativa::query()->count())->toBe(662)
        ->and(Materia::query()->where('es_practica_profesional', true)->count())->toBe(52);

    Carrera::query()->get()->each(function (Carrera $carrera): void {
        expect($carrera->materias()->where('anio', 1)->exists())->toBeTrue()
            ->and($carrera->materias()->where('anio', 2)->exists())->toBeTrue()
            ->and($carrera->materias()->where('anio', 3)->exists())->toBeTrue();
    });

    // Spot check: Desarrollo de Software (odij_id 23)
    $software = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $softwareMateriasIds = $software->materias()->pluck('id');
    expect($softwareMateriasIds)->toHaveCount(27)
        ->and(MateriaCorrelativa::query()->whereIn('materia_id', $softwareMateriasIds)->count())->toBe(47);

    // Spot check: Enfermería (odij_id 24) - distingue práctica profesional real de materias teóricas
    $enfermeria = Carrera::query()->where('odij_id', 24)->firstOrFail();
    expect($enfermeria->materias()->count())->toBe(25);

    $etica = $enfermeria->materias()->where('nombre', 'Ética y Marco Legal en la Práctica')->firstOrFail();
    $practica1 = $enfermeria->materias()->where('nombre', 'Práctica Profesionalizante I')->firstOrFail();
    expect($etica->es_practica_profesional)->toBeFalse()
        ->and($practica1->es_practica_profesional)->toBeTrue();

    // Spot check: Farmacia (odij_id 43) - códigos oficiales y correlativas regular vs aprobada
    $farmacia = Carrera::query()->where('odij_id', 43)->firstOrFail();
    $mate = $farmacia->materias()->where('codigo', 'TSF-1-01')->firstOrFail();
    $quimica = $farmacia->materias()->where('nombre', 'Química General e Inorgánica')->firstOrFail();
    $farmacologia = $farmacia->materias()->where('nombre', 'Farmacología')->firstOrFail();
    $practica1Farm = $farmacia->materias()->where('nombre', 'Práctica Profesionalizante I')->firstOrFail();
    $practica2Farm = $farmacia->materias()->where('nombre', 'Práctica Profesionalizante II')->firstOrFail();

    $corrFarmacologia = MateriaCorrelativa::query()
        ->where('materia_id', $farmacologia->id)
        ->where('correlativa_id', $quimica->id)
        ->firstOrFail();
    $corrPractica = MateriaCorrelativa::query()
        ->where('materia_id', $practica2Farm->id)
        ->where('correlativa_id', $practica1Farm->id)
        ->firstOrFail();

    expect($mate->nombre)->toBe('Matemática y Física Aplicada')
        ->and($corrFarmacologia->condicion)->toBe(CondicionCorrelativa::Regular)
        ->and($corrPractica->condicion)->toBe(CondicionCorrelativa::Aprobada);

    // Spot check: regímenes mapeados al enum (las 449 materias de las 19 carreras son anuales)
    expect(Materia::query()->where('regimen', RegimenMateria::Anual->value)->count())->toBe(449)
        ->and($mate->regimen)->toBe(RegimenMateria::Anual);
});
