<?php

namespace App\Services\Tramites;

use App\Models\TramiteAcademico;
use Barryvdh\DomPDF\Facade\Pdf;

class ConstanciaTramitePdfService
{
    public function renderAlumnoRegular(TramiteAcademico $tramite, int $cicloLectivo): string
    {
        $tramite->loadMissing(['alumno', 'carrera', 'planEstudio']);

        return Pdf::loadView('pdf.constancia-alumno-regular', [
            'tramite' => $tramite,
            'cicloLectivo' => $cicloLectivo,
            'emitidoEn' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait')->output();
    }

    /**
     * @param  array<string, mixed>  $situacion
     */
    public function renderTituloEnTramite(TramiteAcademico $tramite, array $situacion): string
    {
        $tramite->loadMissing(['alumno', 'carrera', 'planEstudio']);

        return Pdf::loadView('pdf.constancia-titulo-en-tramite', [
            'tramite' => $tramite,
            'situacion' => $situacion,
            'emitidoEn' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait')->output();
    }
}
