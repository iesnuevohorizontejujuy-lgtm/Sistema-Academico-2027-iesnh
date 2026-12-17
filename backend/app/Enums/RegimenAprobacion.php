<?php

namespace App\Enums;

enum RegimenAprobacion: string
{
    case Promocional = 'promocional';
    case PromocionExamenFinal = 'promocion_examen_final';
    case ExamenFinal = 'examen_final';

    public function label(): string
    {
        return match ($this) {
            self::Promocional => 'Promocional',
            self::PromocionExamenFinal => 'Promoción / Examen Final',
            self::ExamenFinal => 'Examen Final',
        };
    }
}
