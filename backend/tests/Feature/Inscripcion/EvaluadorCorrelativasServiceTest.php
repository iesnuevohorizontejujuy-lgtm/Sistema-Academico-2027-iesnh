<?php

use App\Enums\CondicionCorrelativa;
use App\Models\Alumno;
use App\Models\Analitico;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Materia;
use App\Models\MateriaCorrelativa;
use App\Services\Inscripcion\EvaluadorCorrelativasService;
use Database\Seeders\CarrerasOdijSeeder;

beforeEach(function (): void {
    $this->seed(CarrerasOdijSeeder::class);
});

it('evalúa correlativas diferenciando condición regular vs aprobada y vencimiento de regularidad', function (): void {
    $this->travelTo(now()->setDate(2026, 6, 15));

    $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
    $plan = $carrera->planesEstudio()->firstOrFail();
    $modulo1 = $plan->modulos()->where('orden', 1)->firstOrFail();
    $modulo2 = $plan->modulos()->where('orden', 2)->firstOrFail();

    $mat1 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $modulo1->id, 'anio' => 1, 'nombre' => 'Algoritmos']);
    $mat2 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $modulo1->id, 'anio' => 1, 'nombre' => 'Matemática']);
    $mat3 = Materia::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $modulo2->id, 'anio' => 2, 'nombre' => 'Estructura de Datos']);

    MateriaCorrelativa::query()->create(['materia_id' => $mat3->id, 'correlativa_id' => $mat1->id, 'condicion' => CondicionCorrelativa::Regular]);
    MateriaCorrelativa::query()->create(['materia_id' => $mat3->id, 'correlativa_id' => $mat2->id, 'condicion' => CondicionCorrelativa::Aprobada]);

    $curso1 = Curso::factory()->create(['carrera_id' => $carrera->id, 'modulo_id' => $modulo1->id, 'ciclo_lectivo' => 2025]);
    $claseMat1 = Clase::factory()->create(['curso_id' => $curso1->id, 'materia_id' => $mat1->id]);
    $claseMat2 = Clase::factory()->create(['curso_id' => $curso1->id, 'materia_id' => $mat2->id]);

    $alumno = Alumno::factory()->create();

    Cursada::query()->create([
        'alumno_id' => $alumno->id,
        'clase_id' => $claseMat1->id,
        'ciclo_lectivo' => 2025,
        'estado' => 'regularizado',
        'vencimiento_regularidad' => '2026-12-31',
    ]);

    Cursada::query()->create([
        'alumno_id' => $alumno->id,
        'clase_id' => $claseMat2->id,
        'ciclo_lectivo' => 2025,
        'estado' => 'regularizado',
        'vencimiento_regularidad' => null,
    ]);

    $evaluador = app(EvaluadorCorrelativasService::class);
    $mat3->load('correlativas');

    $aprobadas = $evaluador->materiasAprobadasIds($alumno);
    $regulares = $evaluador->materiasRegularesVigentesIds($alumno);

    expect($evaluador->cumpleParaCursar($mat3, $aprobadas, $regulares))->toBeFalse();
    expect($evaluador->correlativasFaltantesParaCursar($mat3, $aprobadas, $regulares)->pluck('id')->all())->toBe([$mat2->id]);

    Analitico::query()->create([
        'alumno_id' => $alumno->id,
        'carrera_id' => $carrera->id,
        'plan_estudio_id' => $plan->id,
        'materia_id' => $mat2->id,
        'condicion_final' => 'Examen Final',
        'nota_final' => 8,
    ]);

    $aprobadas = $evaluador->materiasAprobadasIds($alumno);
    expect($evaluador->cumpleParaCursar($mat3, $aprobadas, $regulares))->toBeTrue();

    expect($evaluador->correlativasFaltantesParaRendir($mat3, $aprobadas)->pluck('id')->all())->toBe([$mat1->id]);

    $this->travelTo(now()->setDate(2027, 2, 1));
    $regulares2027 = $evaluador->materiasRegularesVigentesIds($alumno);
    expect($evaluador->cumpleParaCursar($mat3, $aprobadas, $regulares2027))->toBeFalse();
});
