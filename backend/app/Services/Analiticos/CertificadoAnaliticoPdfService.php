<?php

namespace App\Services\Analiticos;

use App\Models\Alumno;
use Barryvdh\DomPDF\Facade\Pdf;

class CertificadoAnaliticoPdfService
{
    public function __construct(
        private readonly SituacionAcademicaService $situacionAcademicaService,
    ) {}

    public function render(Alumno $alumno, ?int $carreraId = null): string
    {
        $situacion = $this->situacionAcademicaService->obtenerParaAlumno($alumno, $carreraId);

        return Pdf::loadView('pdf.certificado-analitico', [
            'situacion' => $situacion,
            'emitidoEn' => now()->format('d/m/Y H:i'),
        ])->setPaper([0, 0, 612, 936], 'portrait')->output();
    }
}
