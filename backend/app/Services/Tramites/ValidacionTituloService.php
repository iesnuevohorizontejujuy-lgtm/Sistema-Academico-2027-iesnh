<?php

namespace App\Services\Tramites;

use App\Models\Alumno;
use App\Services\Analiticos\SituacionAcademicaService;

class ValidacionTituloService
{
    public function __construct(
        private readonly SituacionAcademicaService $situacionAcademicaService,
    ) {}

    /**
     * @return array{valido: bool, errores: list<string>, situacion: array<string, mixed>}
     */
    public function validarParaEgreso(Alumno $alumno, int $carreraId, bool $requiereLegajo = true, bool $requierePlan = true): array
    {
        $errores = [];
        $situacion = $this->situacionAcademicaService->obtenerParaAlumno($alumno, $carreraId);

        if ($requiereLegajo && ! $alumno->legajoCompleto()) {
            $errores[] = 'El legajo documental del estudiante no se encuentra verificado por completo.';
        }

        if ($requierePlan) {
            $totalMaterias = (int) ($situacion['resumen']['total_materias'] ?? 0);
            $aprobadas = (int) ($situacion['resumen']['aprobadas'] ?? 0);

            if ($situacion['carrera'] === null || $totalMaterias === 0) {
                $errores[] = 'El estudiante no posee un plan de estudios activo con materias configuradas.';
            } elseif ($aprobadas < $totalMaterias) {
                $pendientes = $totalMaterias - $aprobadas;
                $errores[] = "El estudiante aún adeuda {$pendientes} materia(s) para completar el 100% del plan de estudios.";
            }
        }

        return [
            'valido' => $errores === [],
            'errores' => $errores,
            'situacion' => $situacion,
        ];
    }
}
