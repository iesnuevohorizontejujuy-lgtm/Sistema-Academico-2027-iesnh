<?php

namespace App\Enums;

enum RegimenMateria: string
{
    case Anual = 'anual';
    case Cuatrimestral1 = 'cuatrimestral_1';
    case Cuatrimestral2 = 'cuatrimestral_2';

    public function label(): string
    {
        return match ($this) {
            self::Anual => 'Anual',
            self::Cuatrimestral1 => '1° Cuatrimestre',
            self::Cuatrimestral2 => '2° Cuatrimestre',
        };
    }
}
