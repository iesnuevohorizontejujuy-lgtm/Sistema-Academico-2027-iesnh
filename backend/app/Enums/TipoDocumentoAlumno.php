<?php

namespace App\Enums;

enum TipoDocumentoAlumno: string
{
    case DniFrente = 'dni_frente';
    case DniDorso = 'dni_dorso';
    case TituloSecundario = 'titulo_secundario';
    case PartidaNacimiento = 'partida_nacimiento';
    case FotoCarnet = 'foto_carnet';

    public function label(): string
    {
        return match ($this) {
            self::DniFrente => 'DNI Frente',
            self::DniDorso => 'DNI Dorso',
            self::TituloSecundario => 'Título Secundario / Constancia',
            self::PartidaNacimiento => 'Partida de Nacimiento',
            self::FotoCarnet => 'Foto Carnet 4x4',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
