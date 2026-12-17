<?php

namespace App\Services\Inscripcion;

use App\Enums\RegimenAprobacion;
use App\Enums\RegimenMateria;
use App\Enums\Turno;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Materia;
use App\Models\OrdenInscripcionMateria;
use App\Models\PeriodoInscripcionMateria;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class InscripcionMateriaService
{
    public function __construct(
        private readonly EvaluadorCorrelativasService $evaluadorCorrelativas,
    ) {}

    public function periodoVigente(?CarbonInterface $ahora = null): ?PeriodoInscripcionMateria
    {
        return PeriodoInscripcionMateria::query()
            ->vigente($ahora)
            ->orderByDesc('ciclo_lectivo')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function materiasDisponibles(Alumno $alumno, ?int $carreraId = null, ?PeriodoInscripcionMateria $periodo = null): array
    {
        $periodo ??= $this->periodoVigente();

        if ($periodo === null) {
            return [
                'habilitado' => false,
                'motivo_bloqueo' => 'No existe un período de inscripción a materias habilitado actualmente.',
                'periodo' => null,
                'carrera' => null,
                'practica_profesional_pagada' => false,
                'materias' => [],
                'materias_bloqueadas_correlativas' => [],
            ];
        }

        if ($alumno->estado !== 'activo') {
            return [
                'habilitado' => false,
                'motivo_bloqueo' => 'El alumno no se encuentra en estado activo para inscribirse.',
                'periodo' => $this->formatearPeriodo($periodo),
                'carrera' => null,
                'practica_profesional_pagada' => false,
                'materias' => [],
                'materias_bloqueadas_correlativas' => [],
            ];
        }

        $alumnoCarrera = $this->resolverAlumnoCarrera($alumno, $carreraId);

        if ($alumnoCarrera === null || $alumnoCarrera->planEstudio === null) {
            return [
                'habilitado' => false,
                'motivo_bloqueo' => 'El alumno no posee una carrera o plan de estudios asignado.',
                'periodo' => $this->formatearPeriodo($periodo),
                'carrera' => null,
                'practica_profesional_pagada' => false,
                'materias' => [],
                'materias_bloqueadas_correlativas' => [],
            ];
        }

        $cicloLectivo = (int) $periodo->ciclo_lectivo;

        $cursosDelCiclo = AlumnoCurso::query()
            ->whereBelongsTo($alumno)
            ->where('ciclo_lectivo', $cicloLectivo)
            ->whereHas('curso', fn ($query) => $query->where('carrera_id', $alumnoCarrera->carrera_id))
            ->with('curso.modulo')
            ->get();

        $cursosHabilitados = $cursosDelCiclo->filter(
            fn (AlumnoCurso $inscripcion): bool => $inscripcion->estaHabilitadoParaCursar(),
        );

        if ($cursosHabilitados->isEmpty()) {
            return [
                'habilitado' => false,
                'motivo_bloqueo' => "Matrícula pendiente en administración para el ciclo lectivo {$cicloLectivo}.",
                'periodo' => $this->formatearPeriodo($periodo),
                'carrera' => [
                    'id' => $alumnoCarrera->carrera->id,
                    'nombre' => $alumnoCarrera->carrera->nombre,
                    'plan_estudio_id' => $alumnoCarrera->plan_estudio_id,
                    'plan_nombre' => $alumnoCarrera->planEstudio->nombre,
                    'cohorte' => $alumnoCarrera->cohorte,
                ],
                'practica_profesional_pagada' => false,
                'materias' => [],
                'materias_bloqueadas_correlativas' => [],
            ];
        }

        $maximoOrden = (int) $cursosHabilitados->max(
            fn (AlumnoCurso $inscripcion): int => (int) $inscripcion->curso->modulo->orden,
        );
        $practicaProfesionalPagada = $cursosHabilitados->contains(
            fn (AlumnoCurso $inscripcion): bool => (bool) $inscripcion->practica_profesional_pagada,
        );
        $cursosHabilitadosIds = $cursosHabilitados->pluck('curso_id')->unique()->values();

        $aprobadasIds = $this->evaluadorCorrelativas->materiasAprobadasIds($alumno);
        $regularesVigentesIds = $this->evaluadorCorrelativas->materiasRegularesVigentesIds($alumno);

        $cursadasAlumno = Cursada::query()
            ->whereBelongsTo($alumno)
            ->with('clase:id,materia_id')
            ->get();

        $cursandoEnCicloIds = $cursadasAlumno
            ->filter(fn (Cursada $cursada): bool => $cursada->ciclo_lectivo === $cicloLectivo && $cursada->estado === 'cursando')
            ->pluck('clase.materia_id')
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->flip();

        $cursadasPorMateria = $cursadasAlumno->groupBy(
            fn (Cursada $cursada): int => (int) $cursada->clase->materia_id,
        );

        $materiasEnOrdenPendiente = OrdenInscripcionMateria::query()
            ->whereBelongsTo($alumno)
            ->where('periodo_inscripcion_id', $periodo->id)
            ->whereIn('status', ['payment_pending', 'pending', 'in_process'])
            ->with('items:id,orden_id,materia_id')
            ->get()
            ->flatMap(fn (OrdenInscripcionMateria $orden): Collection => $orden->items->pluck('materia_id'))
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->flip();

        $materiasPlan = Materia::query()
            ->where('carrera_id', $alumnoCarrera->carrera_id)
            ->where('activa', true)
            ->whereHas('modulo', function ($query) use ($alumnoCarrera, $maximoOrden): void {
                $query->where('plan_estudio_id', $alumnoCarrera->plan_estudio_id)
                    ->where('orden', '<=', $maximoOrden);
            })
            ->with(['modulo', 'correlativas'])
            ->orderBy('anio')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $clasesActivasPorMateria = Clase::query()
            ->where('activa', true)
            ->whereIn('materia_id', $materiasPlan->pluck('id'))
            ->whereHas('curso', function ($query) use ($alumnoCarrera, $cicloLectivo): void {
                $query->where('carrera_id', $alumnoCarrera->carrera_id)
                    ->where('ciclo_lectivo', $cicloLectivo)
                    ->where('estado', 'activo');
            })
            ->with(['curso.modulo', 'docente', 'horarios'])
            ->withCount([
                'cursadas as inscriptos_count' => fn ($query) => $query
                    ->where('ciclo_lectivo', $cicloLectivo)
                    ->where('estado', 'cursando'),
            ])
            ->orderBy('id')
            ->get()
            ->groupBy('materia_id');

        $aprobadasLookup = $aprobadasIds->flip();
        $regularesLookup = $regularesVigentesIds->flip();

        $habilitadas = [];
        $bloqueadas = [];

        foreach ($materiasPlan as $materia) {
            if ($aprobadasLookup->has($materia->id) || $regularesLookup->has($materia->id) || $cursandoEnCicloIds->has($materia->id)) {
                continue;
            }

            $previas = $cursadasPorMateria->get($materia->id, collect());
            $tuvoFallaPrevia = $previas->contains(
                fn (Cursada $cursada): bool => in_array($cursada->estado, ['libre', 'ausente', 'regularizado'], true),
            );

            if ($tuvoFallaPrevia) {
                $tipoInscripcion = 'recursada';
                $esRecursada = true;
            } elseif ($materia->modulo->orden < $maximoOrden) {
                $tipoInscripcion = 'pendiente_anio_anterior';
                $esRecursada = false;
            } else {
                $tipoInscripcion = 'cursada';
                $esRecursada = false;
            }

            $faltantes = $this->evaluadorCorrelativas->correlativasFaltantesParaCursar(
                $materia,
                $aprobadasIds,
                $regularesVigentesIds,
            );

            if ($faltantes->isNotEmpty()) {
                $bloqueadas[] = [
                    'materia_id' => $materia->id,
                    'nombre' => $materia->nombre,
                    'anio' => $materia->anio,
                    'modulo' => $materia->modulo->nombre,
                    'correlativas_faltantes' => $faltantes->map(fn (Materia $corr): array => [
                        'id' => $corr->id,
                        'nombre' => $corr->nombre,
                        'condicion' => $corr->pivot->condicion ?? 'regular',
                    ])->values()->all(),
                ];

                continue;
            }

            /** @var Collection<int, Clase> $clasesMateria */
            $clasesMateria = $clasesActivasPorMateria->get($materia->id, collect())
                ->filter(fn (Clase $clase): bool => $clase->cupo_maximo === null || (int) $clase->inscriptos_count < $clase->cupo_maximo);

            if ($tipoInscripcion === 'cursada') {
                $clasesCursoPropio = $clasesMateria->filter(
                    fn (Clase $clase): bool => $cursosHabilitadosIds->contains($clase->curso_id),
                );

                if ($clasesCursoPropio->isNotEmpty()) {
                    $clasesMateria = $clasesCursoPropio;
                }
            }

            $habilitadas[] = [
                'materia_id' => $materia->id,
                'codigo' => $materia->codigo,
                'nombre' => $materia->nombre,
                'anio' => $materia->anio,
                'modulo_id' => $materia->modulo_id,
                'modulo' => $materia->modulo->nombre,
                'regimen' => $materia->regimen instanceof RegimenMateria ? $materia->regimen->value : (string) $materia->regimen,
                'regimen_aprobacion' => $materia->regimen_aprobacion instanceof RegimenAprobacion ? $materia->regimen_aprobacion->value : (string) $materia->regimen_aprobacion,
                'es_practica_profesional' => (bool) $materia->es_practica_profesional,
                'es_recursada' => $esRecursada,
                'tipo_inscripcion' => $tipoInscripcion,
                'en_orden_pendiente' => $materiasEnOrdenPendiente->has($materia->id),
                'clases_disponibles' => $clasesMateria->values()->map(fn (Clase $clase): array => [
                    'clase_id' => $clase->id,
                    'curso_id' => $clase->curso_id,
                    'curso_nombre' => $clase->curso->nombre,
                    'turno' => $clase->curso->turno instanceof Turno ? $clase->curso->turno->value : (string) $clase->curso->turno,
                    'docente' => $clase->docente ? "{$clase->docente->apellido}, {$clase->docente->nombre}" : null,
                    'cupo_maximo' => $clase->cupo_maximo,
                    'inscriptos_count' => (int) $clase->inscriptos_count,
                    'horarios' => $clase->horarios->map(fn ($horario): array => [
                        'dia_semana' => $horario->dia_semana,
                        'hora_inicio' => $horario->hora_inicio,
                        'hora_fin' => $horario->hora_fin,
                        'aula' => $horario->aula,
                    ])->values()->all(),
                ])->all(),
            ];
        }

        return [
            'habilitado' => true,
            'motivo_bloqueo' => null,
            'periodo' => $this->formatearPeriodo($periodo),
            'carrera' => [
                'id' => $alumnoCarrera->carrera->id,
                'nombre' => $alumnoCarrera->carrera->nombre,
                'plan_estudio_id' => $alumnoCarrera->plan_estudio_id,
                'plan_nombre' => $alumnoCarrera->planEstudio->nombre,
                'cohorte' => $alumnoCarrera->cohorte,
            ],
            'practica_profesional_pagada' => $practicaProfesionalPagada,
            'materias' => $habilitadas,
            'materias_bloqueadas_correlativas' => $bloqueadas,
        ];
    }

    /**
     * @param  Collection<int, Clase>  $clases
     * @return list<array<string, mixed>>
     */
    public function detectarChoquesHorarios(Collection $clases): array
    {
        $clasesList = $clases->values();
        $choques = [];

        for ($i = 0; $i < $clasesList->count(); $i++) {
            for ($j = $i + 1; $j < $clasesList->count(); $j++) {
                $claseA = $clasesList[$i];
                $claseB = $clasesList[$j];

                foreach ($claseA->horarios as $horarioA) {
                    foreach ($claseB->horarios as $horarioB) {
                        if ($horarioA->dia_semana !== $horarioB->dia_semana) {
                            continue;
                        }

                        if ($horarioA->hora_inicio < $horarioB->hora_fin && $horarioA->hora_fin > $horarioB->hora_inicio) {
                            $choques[] = [
                                'dia_semana' => $horarioA->dia_semana,
                                'clase_a_id' => $claseA->id,
                                'materia_a' => $claseA->materia->nombre,
                                'clase_b_id' => $claseB->id,
                                'materia_b' => $claseB->materia->nombre,
                                'rango_a' => "{$horarioA->hora_inicio}-{$horarioA->hora_fin}",
                                'rango_b' => "{$horarioB->hora_inicio}-{$horarioB->hora_fin}",
                            ];
                        }
                    }
                }
            }
        }

        return $choques;
    }

    public function resolverAlumnoCarrera(Alumno $alumno, ?int $carreraId = null): ?AlumnoCarrera
    {
        return AlumnoCarrera::query()
            ->whereBelongsTo($alumno)
            ->where('estado', 'activo')
            ->when($carreraId !== null, fn ($query) => $query->where('carrera_id', $carreraId))
            ->with(['carrera', 'planEstudio'])
            ->orderBy('id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatearPeriodo(PeriodoInscripcionMateria $periodo): array
    {
        return [
            'id' => $periodo->id,
            'nombre' => $periodo->nombre,
            'ciclo_lectivo' => $periodo->ciclo_lectivo,
            'fecha_inicio' => $periodo->fecha_inicio?->toIso8601String(),
            'fecha_fin' => $periodo->fecha_fin?->toIso8601String(),
            'monto' => (float) $periodo->monto,
            'modo_cobro' => $periodo->modo_cobro,
            'exime_si_matricula_externa' => (bool) $periodo->exime_si_matricula_externa,
        ];
    }
}
