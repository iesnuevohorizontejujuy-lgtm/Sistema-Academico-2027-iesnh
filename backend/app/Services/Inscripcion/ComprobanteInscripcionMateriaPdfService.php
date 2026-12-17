<?php

namespace App\Services\Inscripcion;

use App\Models\OrdenInscripcionMateria;
use Barryvdh\DomPDF\Facade\Pdf;

class ComprobanteInscripcionMateriaPdfService
{
    public function render(OrdenInscripcionMateria $orden): string
    {
        $orden->loadMissing([
            'alumno',
            'carrera',
            'planEstudio',
            'periodoInscripcion',
            'items.materia',
            'items.clase.curso',
            'items.clase.horarios',
        ]);

        return Pdf::loadView('pdf.comprobante-inscripcion-materias', [
            'orden' => $orden,
        ])->setPaper('a4', 'portrait')->output();
    }
}
