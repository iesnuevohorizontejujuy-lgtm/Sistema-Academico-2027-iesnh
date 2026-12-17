<?php

namespace App\Services\Alumno;

use App\Models\Alumno;
use App\Models\Cursada;
use App\Models\Horario;
use App\Models\InscripcionMesa;

class AgendaAlumnoService
{
    /**
     * @return array{cursos: list<array<string, mixed>>, proximos_examenes: list<array<string, mixed>>}
     */
    public function obtenerParaAlumno(Alumno $alumno): array
    {
        $cursadas = Cursada::query()
            ->where('alumno_id', $alumno->id)
            ->where('estado', 'cursando')
            ->with([
                'clase.materia:id,nombre,anio',
                'clase.docente:id,apellido,nombre',
                'clase.curso.carrera:id,nombre',
                'clase.curso.modulo:id,nombre',
                'clase.horarios' => fn ($query) => $query->orderBy('hora_inicio'),
            ])
            ->get();

        $inscripcionesMesaAbiertas = InscripcionMesa::query()
            ->where('alumno_id', $alumno->id)
            ->where('estado', 'inscripto')
            ->whereHas('mesaExamen', fn ($query) => $query->where('estado', 'abierta'))
            ->with(['mesaExamen.materia:id,nombre,carrera_id'])
            ->get()
            ->sortBy(fn (InscripcionMesa $item): string => (string) ($item->mesaExamen?->fecha?->toDateString() ?? ''))
            ->values();

        $proximosExamenes = $inscripcionesMesaAbiertas
            ->map(fn (InscripcionMesa $item): array => [
                'id' => $item->id,
                'mesa_examen_id' => $item->mesa_examen_id,
                'nombre' => "Examen Final — {$item->mesaExamen?->materia?->nombre}",
                'fecha' => $item->mesaExamen?->fecha?->toDateString(),
                'hora' => $item->mesaExamen?->hora ? substr((string) $item->mesaExamen->hora, 0, 5) : null,
                'aula' => $item->mesaExamen?->aula,
                'condicion' => $item->condicion_inscripcion,
                'materia' => [
                    'id' => $item->mesaExamen?->materia?->id,
                    'nombre' => $item->mesaExamen?->materia?->nombre,
                    'carrera_id' => $item->mesaExamen?->materia?->carrera_id,
                ],
            ])
            ->values()
            ->all();

        $cursosAgrupados = [];

        /** @var Cursada $cursada */
        foreach ($cursadas as $cursada) {
            $curso = $cursada->clase?->curso;

            if ($curso === null) {
                continue;
            }

            if (! array_key_exists($curso->id, $cursosAgrupados)) {
                $examenesCarrera = array_values(array_filter(
                    $proximosExamenes,
                    static fn (array $examen): bool => (int) ($examen['materia']['carrera_id'] ?? 0) === $curso->carrera_id,
                ));

                $cursosAgrupados[$curso->id] = [
                    'id' => $curso->id,
                    'nombre' => $curso->nombre,
                    'division' => $curso->nombre,
                    'carrera' => $curso->carrera?->nombre,
                    'modulo' => $curso->modulo?->nombre,
                    'ciclo_lectivo' => $curso->ciclo_lectivo,
                    'horarios' => [
                        'Lunes' => [],
                        'Martes' => [],
                        'Miércoles' => [],
                        'Jueves' => [],
                        'Viernes' => [],
                        'Sábado' => [],
                    ],
                    'examenes' => $examenesCarrera,
                ];
            }

            /** @var Horario $horario */
            foreach ($cursada->clase->horarios as $horario) {
                $dia = $this->normalizarDiaSemana((string) $horario->dia_semana);

                $cursosAgrupados[$curso->id]['horarios'][$dia][] = [
                    'id' => $horario->id,
                    'clase_id' => $cursada->clase_id,
                    'materia' => [
                        'id' => $cursada->clase->materia?->id,
                        'nombre' => $cursada->clase->materia?->nombre,
                    ],
                    'docente' => $cursada->clase->docente
                        ? "{$cursada->clase->docente->apellido}, {$cursada->clase->docente->nombre}"
                        : null,
                    'hora_inicio' => substr((string) $horario->hora_inicio, 0, 5),
                    'hora_fin' => substr((string) $horario->hora_fin, 0, 5),
                    'aula' => $horario->aula,
                ];
            }
        }

        return [
            'cursos' => array_values($cursosAgrupados),
            'proximos_examenes' => $proximosExamenes,
        ];
    }

    private function normalizarDiaSemana(string $dia): string
    {
        $limpio = mb_strtolower(trim($dia), 'UTF-8');
        $limpio = strtr($limpio, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);

        return match ($limpio) {
            'lunes' => 'Lunes',
            'martes' => 'Martes',
            'miercoles' => 'Miércoles',
            'jueves' => 'Jueves',
            'viernes' => 'Viernes',
            'sabado' => 'Sábado',
            default => ucfirst($limpio),
        };
    }
}
