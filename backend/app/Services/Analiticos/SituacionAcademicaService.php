<?php

namespace App\Services\Analiticos;

use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\Analitico;
use App\Models\Cursada;
use App\Models\Materia;
use App\Models\Modulo;
use App\Services\Inscripcion\EvaluadorCorrelativasService;

class SituacionAcademicaService
{
    public function __construct(
        private readonly EvaluadorCorrelativasService $evaluadorCorrelativas,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function obtenerParaAlumno(Alumno $alumno, ?int $carreraId = null): array
    {
        $alumnoCarrera = AlumnoCarrera::query()
            ->whereBelongsTo($alumno)
            ->when($carreraId !== null, fn ($query) => $query->where('carrera_id', $carreraId))
            ->when($carreraId === null, fn ($query) => $query->where('estado', 'activo'))
            ->with([
                'carrera',
                'planEstudio.modulos' => fn ($query) => $query->orderBy('orden'),
                'planEstudio.modulos.materias' => fn ($query) => $query
                    ->where('activa', true)
                    ->with('correlativas')
                    ->orderBy('orden')
                    ->orderBy('id'),
            ])
            ->orderBy('id')
            ->first();

        if ($alumnoCarrera === null || $alumnoCarrera->planEstudio === null) {
            return [
                'carrera' => null,
                'resumen' => [
                    'total_materias' => 0,
                    'aprobadas' => 0,
                    'regulares_vigentes' => 0,
                    'cursando' => 0,
                    'pendientes' => 0,
                    'promedio' => null,
                    'porcentaje_avance' => 0.0,
                ],
                'modulos' => [],
            ];
        }

        $analiticosPorMateria = Analitico::query()
            ->whereBelongsTo($alumno)
            ->where('carrera_id', $alumnoCarrera->carrera_id)
            ->get()
            ->keyBy('materia_id');

        $cursadas = Cursada::query()
            ->whereBelongsTo($alumno)
            ->with('clase:id,materia_id')
            ->get();

        $cursandoIds = $cursadas
            ->where('estado', 'cursando')
            ->pluck('clase.materia_id')
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->flip();

        $aprobadasIds = $this->evaluadorCorrelativas->materiasAprobadasIds($alumno);
        $regularesVigentesIds = $this->evaluadorCorrelativas->materiasRegularesVigentesIds($alumno);

        $aprobadasLookup = $aprobadasIds->flip();
        $regularesLookup = $regularesVigentesIds->flip();

        $totalMaterias = 0;
        $totalAprobadas = 0;
        $totalRegulares = 0;
        $totalCursando = 0;
        $totalPendientes = 0;
        $notasAprobadas = [];
        $modulosPayload = [];

        /** @var Modulo $modulo */
        foreach ($alumnoCarrera->planEstudio->modulos as $modulo) {
            $materiasPayload = [];

            /** @var Materia $materia */
            foreach ($modulo->materias as $materia) {
                $totalMaterias++;

                /** @var Analitico|null $analitico */
                $analitico = $analiticosPorMateria->get($materia->id);
                $estaAprobada = $aprobadasLookup->has($materia->id);
                $esRegular = ! $estaAprobada && $regularesLookup->has($materia->id);
                $estaCursando = ! $estaAprobada && ! $esRegular && $cursandoIds->has($materia->id);

                if ($estaAprobada) {
                    $estadoAcademico = 'aprobada';
                    $totalAprobadas++;

                    if ($analitico !== null && $analitico->nota_final !== null) {
                        $notasAprobadas[] = (float) $analitico->nota_final;
                    }
                } elseif ($esRegular) {
                    $estadoAcademico = 'regular_vigente';
                    $totalRegulares++;
                } elseif ($estaCursando) {
                    $estadoAcademico = 'cursando';
                    $totalCursando++;
                } else {
                    $estadoAcademico = 'pendiente';
                    $totalPendientes++;
                }

                $materiasPayload[] = [
                    'materia_id' => $materia->id,
                    'codigo' => $materia->codigo,
                    'nombre' => $materia->nombre,
                    'anio' => $materia->anio,
                    'regimen' => $materia->regimen?->label(),
                    'estado_academico' => $estadoAcademico,
                    'condicion_final' => $analitico?->condicion_final,
                    'nota_final' => $analitico?->nota_final !== null ? (float) $analitico->nota_final : null,
                    'fecha_nota_final' => $analitico?->fecha_nota_final?->toDateString(),
                    'libro' => $analitico?->libro,
                    'folio' => $analitico?->folio,
                    'puede_cursar' => $this->evaluadorCorrelativas->cumpleParaCursar($materia, $aprobadasIds, $regularesVigentesIds),
                    'puede_rendir' => $this->evaluadorCorrelativas->correlativasFaltantesParaRendir($materia, $aprobadasIds)->isEmpty(),
                ];
            }

            $modulosPayload[] = [
                'modulo_id' => $modulo->id,
                'nombre' => $modulo->nombre,
                'orden' => $modulo->orden,
                'materias' => $materiasPayload,
            ];
        }

        $promedio = count($notasAprobadas) > 0
            ? round(array_sum($notasAprobadas) / count($notasAprobadas), 2)
            : null;

        $porcentajeAvance = $totalMaterias > 0
            ? round(($totalAprobadas / $totalMaterias) * 100, 2)
            : 0.0;

        return [
            'alumno' => [
                'id' => $alumno->id,
                'dni' => $alumno->dni,
                'apellido' => $alumno->apellido,
                'nombre' => $alumno->nombre,
            ],
            'carrera' => [
                'id' => $alumnoCarrera->carrera->id,
                'nombre' => $alumnoCarrera->carrera->nombre,
                'resolucion' => $alumnoCarrera->carrera->resolucion,
                'plan_estudio_id' => $alumnoCarrera->plan_estudio_id,
                'plan_nombre' => $alumnoCarrera->planEstudio->nombre,
                'plan_resolucion' => $alumnoCarrera->planEstudio->resolucion,
                'cohorte' => $alumnoCarrera->cohorte,
            ],
            'resumen' => [
                'total_materias' => $totalMaterias,
                'aprobadas' => $totalAprobadas,
                'regulares_vigentes' => $totalRegulares,
                'cursando' => $totalCursando,
                'pendientes' => $totalPendientes,
                'promedio' => $promedio,
                'porcentaje_avance' => $porcentajeAvance,
            ],
            'modulos' => $modulosPayload,
        ];
    }
}
