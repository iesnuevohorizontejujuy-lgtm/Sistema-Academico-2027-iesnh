<?php

namespace App\Enums;

enum EstadoDocumentoAlumno: string
{
    case Pendiente = 'pendiente';
    case PresentadoDigital = 'presentado_digital';
    case PresentadoFisico = 'presentado_fisico';
    case Verificado = 'verificado';
    case Observado = 'observado';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::PresentadoDigital => 'Presentado Digital',
            self::PresentadoFisico => 'Presentado Físico',
            self::Verificado => 'Verificado',
            self::Observado => 'Observado',
        };
    }
}
