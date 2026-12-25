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
        ]);

        $paginas = $orden->items->values()->chunk(8);

        if ($paginas->isEmpty()) {
            $paginas = collect([collect()]);
        }

        return Pdf::loadView('pdf.comprobante-inscripcion-materias', [
            'orden' => $orden,
            'paginas' => $paginas,
        ])->setPaper('a4', 'landscape')->output();
    }
}
