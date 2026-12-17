<?php

namespace App\Support;

use App\Enums\Turno;
use Illuminate\Support\Str;

class AsocodijNombreNormalizer
{
    public static function carrera(string $nombre): string
    {
        $ascii = Str::lower(Str::ascii(trim($nombre)));
        $clean = preg_replace('/[^a-z0-9\s]+/', ' ', $ascii) ?? $ascii;
        $expanded = preg_replace('/\btec\b/', 'tecnicatura', $clean) ?? $clean;
        $expanded = preg_replace('/\bsup\b/', 'superior', $expanded) ?? $expanded;

        return Str::squish($expanded);
    }

    public static function curso(string $curso): string
    {
        return Str::squish(Str::lower(Str::ascii(trim($curso))));
    }

    public static function extraerOrdenCurso(string $curso): ?int
    {
        if (preg_match('/(\d+)/', $curso, $matches) === 1) {
            $orden = (int) $matches[1];

            return $orden > 0 ? $orden : null;
        }

        return null;
    }

    /**
     * @return array{apellido: string, nombre: string}
     */
    public static function nombreCompleto(string $nombreCompleto): array
    {
        $limpio = Str::squish($nombreCompleto);

        if ($limpio === '') {
            return [
                'apellido' => 'Sin Apellido',
                'nombre' => 'Sin Nombre',
            ];
        }

        if (str_contains($limpio, ',')) {
            [$apellidoRaw, $nombreRaw] = explode(',', $limpio, 2);

            return [
                'apellido' => self::titleCase($apellidoRaw),
                'nombre' => self::titleCase($nombreRaw),
            ];
        }

        $partes = preg_split('/\s+/', $limpio, 2);

        return [
            'apellido' => self::titleCase($partes[0] ?? ''),
            'nombre' => self::titleCase($partes[1] ?? ''),
        ];
    }

    public static function division(?string $division): string
    {
        $limpia = Str::squish((string) $division);

        if ($limpia === '') {
            return '1º División';
        }

        return self::titleCase($limpia);
    }

    public static function turno(?string $turno): Turno
    {
        $normalizado = Str::upper(Str::ascii(Str::squish((string) $turno)));

        return match ($normalizado) {
            'MANANA' => Turno::Manana,
            'TARDE' => Turno::Tarde,
            'NOCHE' => Turno::Noche,
            default => Turno::SinTurno,
        };
    }

    public static function dni(?string $dni): string
    {
        return preg_replace('/\D+/', '', (string) $dni) ?? '';
    }

    private static function titleCase(string $texto): string
    {
        $squished = Str::squish($texto);

        if ($squished === '') {
            return '';
        }

        return mb_convert_case(mb_strtolower($squished, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
}
