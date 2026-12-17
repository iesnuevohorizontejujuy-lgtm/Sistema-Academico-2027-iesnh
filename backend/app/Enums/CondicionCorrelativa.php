<?php

namespace App\Enums;

enum CondicionCorrelativa: string
{
    case Regular = 'regular';
    case Aprobada = 'aprobada';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular',
            self::Aprobada => 'Aprobada',
        };
    }
}
