<?php

namespace App\Enums;

enum ActaVolanteEstadoNomina: string
{
    case Incluido = 'incluido';
    case Excluido = 'excluido';

    public function label(): string
    {
        return match ($this) {
            self::Incluido => 'Incluido',
            self::Excluido => 'Excluido',
        };
    }
}
