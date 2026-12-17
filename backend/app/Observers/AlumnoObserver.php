<?php

namespace App\Observers;

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\TipoDocumentoAlumno;
use App\Models\Alumno;
use App\Models\AlumnoDocumento;

class AlumnoObserver
{
    public function created(Alumno $alumno): void
    {
        foreach (TipoDocumentoAlumno::cases() as $tipo) {
            AlumnoDocumento::query()->firstOrCreate(
                [
                    'alumno_id' => $alumno->id,
                    'tipo_documento' => $tipo->value,
                ],
                [
                    'estado' => EstadoDocumentoAlumno::Pendiente,
                    'presentado_fisico' => false,
                ],
            );
        }
    }
}
