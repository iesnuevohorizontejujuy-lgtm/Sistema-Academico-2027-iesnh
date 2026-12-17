<?php

namespace App\Enums;

enum LlamadoExamen: string
{
    case PrimerLlamado = 'primer_llamado';
    case SegundoLlamado = 'segundo_llamado';

    public function label(): string
    {
        return match ($this) {
            self::PrimerLlamado => '1er Llamado',
            self::SegundoLlamado => '2do Llamado',
        };
    }
}
