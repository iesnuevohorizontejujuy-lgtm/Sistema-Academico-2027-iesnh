<?php

namespace Database\Seeders;

use App\Actions\Auth\AprovisionarCuentaSgaAction;
use App\Enums\Turno;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\Analitico;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Materia;
use App\Models\User;
use App\Services\Inscripcion\EvaluadorCorrelativasService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AlumnoSrTestSeeder extends Seeder
{
    private const DNI = '99999999';

    private const CICLO = 2027;

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Este seeder de prueba no se puede ejecutar en producción.');
        }

        $carrera = Carrera::query()->where('odij_id', 23)->first();
        $plan = $carrera?->planesEstudio()->where('activo', true)->first();
        $primero = $plan?->modulos()->where('orden', 1)->first();
        $segundo = $plan?->modulos()->where('orden', 2)->first();

        if (! $carrera || ! $plan || ! $primero || ! $segundo) {
            throw new RuntimeException('Falta la carrera o su plan de estudios. Ejecutá primero CarrerasOdijSeeder.');
        }

        $materiasPrimero = Materia::query()->where('modulo_id', $primero->id)->where('activa', true)->orderBy('orden')->orderBy('id')->get();
        $materiasSegundo = Materia::query()->where('modulo_id', $segundo->id)->where('activa', true)->with('correlativas')->orderBy('orden')->orderBy('id')->get();

        if ($materiasPrimero->count() < 2 || $materiasSegundo->count() < 4) {
            throw new RuntimeException('Faltan materias del plan. Ejecutá primero MateriasCarrerasSeeder.');
        }

        DB::transaction(function () use ($carrera, $plan, $segundo, $materiasPrimero, $materiasSegundo): void {
            $alumno = Alumno::query()->where('dni', self::DNI)->first();

            if ($alumno && ($alumno->apellido !== 'TEST' || $alumno->nombre !== 'SR')) {
                throw new RuntimeException('El DNI de prueba ya pertenece a otro alumno. No se modificaron sus datos.');
            }

            if (! $alumno && User::query()->where('userName', self::DNI)->exists()) {
                throw new RuntimeException('El usuario de prueba ya pertenece a otra cuenta. No se modificaron sus datos.');
            }

            $alumno ??= Alumno::query()->create([
                'dni' => self::DNI,
                'apellido' => 'TEST',
                'nombre' => 'SR',
                'estado' => 'activo',
            ]);
            app(AprovisionarCuentaSgaAction::class)->paraAlumno($alumno);

            $alumnoCarrera = AlumnoCarrera::query()->firstOrCreate(
                ['alumno_id' => $alumno->id, 'carrera_id' => $carrera->id],
                ['plan_estudio_id' => $plan->id, 'cohorte' => self::CICLO - 1, 'estado' => 'activo', 'origen_alta' => 'manual'],
            );

            $curso = Curso::query()->firstOrCreate(
                ['carrera_id' => $carrera->id, 'modulo_id' => $segundo->id, 'ciclo_lectivo' => self::CICLO, 'nombre' => '2° TEST', 'turno' => Turno::Tarde],
                ['estado' => 'activo'],
            );

            AlumnoCurso::query()->firstOrCreate(
                ['alumno_id' => $alumno->id, 'curso_id' => $curso->id],
                ['alumno_carrera_id' => $alumnoCarrera->id, 'ciclo_lectivo' => self::CICLO, 'fecha_inscripcion' => '2027-03-01', 'matricula_pagada' => true, 'estado_odij' => 'activo', 'origen' => 'manual'],
            );

            foreach ($materiasPrimero->slice(0, -1) as $materia) {
                Analitico::query()->firstOrCreate(
                    ['alumno_id' => $alumno->id, 'materia_id' => $materia->id],
                    ['carrera_id' => $carrera->id, 'plan_estudio_id' => $plan->id, 'condicion_final' => 'Examen Final', 'nota_final' => 8, 'fecha_nota_final' => '2026-12-15'],
                );
            }

            $evaluador = app(EvaluadorCorrelativasService::class);
            $aprobadas = $evaluador->materiasAprobadasIds($alumno);
            $regulares = $evaluador->materiasRegularesVigentesIds($alumno);
            $inscriptas = 0;

            foreach ($materiasSegundo as $materia) {
                $clase = Clase::query()->firstOrCreate(['curso_id' => $curso->id, 'materia_id' => $materia->id], ['activa' => true]);

                if ($inscriptas >= 3 || ! $evaluador->cumpleParaCursar($materia, $aprobadas, $regulares)) {
                    continue;
                }

                Cursada::query()->firstOrCreate(
                    ['alumno_id' => $alumno->id, 'clase_id' => $clase->id, 'ciclo_lectivo' => self::CICLO],
                    ['modalidad' => 'regular', 'tipo_inscripcion' => 'cursada', 'estado' => 'cursando'],
                );
                $inscriptas++;
            }

            if ($inscriptas < 3) {
                throw new RuntimeException('No hay suficientes materias de segundo año con correlativas cumplidas.');
            }
        });

        $this->command?->info('Alumno Sr Test creado. DNI y clave inicial: '.self::DNI.'. Ciclo lectivo: '.self::CICLO.'.');
    }
}
