<?php

namespace App\Enums;

enum Turno: string
{
    case Manana = 'Mañana';
    case Tarde = 'Tarde';
    case Noche = 'Noche';
    case SinTurno = 'Sin turno';

    public function label(): string
    {
        return $this->value;
    }
}
