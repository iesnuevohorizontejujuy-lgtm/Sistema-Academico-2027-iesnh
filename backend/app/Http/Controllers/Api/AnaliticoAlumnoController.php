<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alumno;
use App\Services\Analiticos\CertificadoAnaliticoPdfService;
use App\Services\Analiticos\SituacionAcademicaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AnaliticoAlumnoController extends Controller
{
    public function __construct(
        private readonly SituacionAcademicaService $situacionAcademicaService,
        private readonly CertificadoAnaliticoPdfService $pdfService,
    ) {}

    public function situacionAcademica(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $carreraId = $request->filled('carrera_id') ? $request->integer('carrera_id') : null;

        return response()->json(
            $this->situacionAcademicaService->obtenerParaAlumno($alumno, $carreraId),
        );
    }

    public function descargarAnalitico(Request $request): Response
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;
        $carreraId = $request->filled('carrera_id') ? $request->integer('carrera_id') : null;

        $pdf = $this->pdfService->render($alumno, $carreraId);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"analitico-{$alumno->dni}.pdf\"",
        ]);
    }
}
