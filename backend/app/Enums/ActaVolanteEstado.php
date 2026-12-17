<?php

namespace App\Enums;

enum ActaVolanteEstado: string
{
    case Borrador = 'borrador';
    case Emitida = 'emitida';
    case Cerrada = 'cerrada';
    case Anulada = 'anulada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Emitida => 'Emitida',
            self::Cerrada => 'Cerrada',
            self::Anulada => 'Anulada',
        };
    }
}
