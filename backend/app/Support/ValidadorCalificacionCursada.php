<?php

namespace App\Support;

use App\Enums\RegimenAprobacion;
use App\Models\ConfiguracionAcademica;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class ValidadorCalificacionCursada
{
    /**
     * @var list<string>
     */
    public const ESTADOS_DOCENTE = [
        'promocionado',
        'regularizado',
        'libre',
        'ausente',
    ];

    /**
     * @var list<string>
     */
    public const ESTADOS_RECTIFICACION = [
        'cursando',
        'promocionado',
        'regularizado',
        'libre',
        'ausente',
        'equivalencia',
    ];

    public static function validar(
        RegimenAprobacion $regimen,
        string $estado,
        ?float $nota,
        bool $permitirEquivalencia = false,
        string $fieldPrefix = 'estado',
    ): void {
        $estadosPermitidos = $permitirEquivalencia ? self::ESTADOS_RECTIFICACION : self::ESTADOS_DOCENTE;

        if (! in_array($estado, $estadosPermitidos, true)) {
            throw ValidationException::withMessages([
                $fieldPrefix => ["El estado [{$estado}] no está permitido en esta operación."],
            ]);
        }

        if ($estado === 'cursando') {
            if ($nota !== null) {
                throw ValidationException::withMessages([
                    $fieldPrefix => ['Una cursada en estado cursando no puede tener nota final.'],
                ]);
            }

            return;
        }

        if ($estado === 'ausente') {
            if ($nota !== null) {
                throw ValidationException::withMessages([
                    $fieldPrefix => ['Un alumno ausente no debe tener nota numérica.'],
                ]);
            }

            return;
        }

        if ($estado === 'equivalencia') {
            if ($nota !== null && ($nota < 1.0 || $nota > 10.0)) {
                throw ValidationException::withMessages([
                    $fieldPrefix => ['La nota de equivalencia debe estar entre 1.00 y 10.00.'],
                ]);
            }

            return;
        }

        if ($estado === 'promocionado') {
            if ($regimen === RegimenAprobacion::ExamenFinal) {
                throw ValidationException::withMessages([
                    $fieldPrefix => ['La materia es de examen final obligatorio y no admite promoción directa.'],
                ]);
            }

            if ($nota === null || $nota < 7.0 || $nota > 10.0) {
                throw ValidationException::withMessages([
                    $fieldPrefix => ['Para promocionar la nota final es obligatoria entre 7.00 y 10.00.'],
                ]);
            }

            return;
        }

        if ($estado === 'regularizado') {
            if ($regimen === RegimenAprobacion::Promocional) {
                throw ValidationException::withMessages([
                    $fieldPrefix => ['Una materia exclusivamente promocional no admite estado regularizado.'],
                ]);
            }

            if ($nota !== null && ($nota < 4.0 || $nota > 6.99)) {
                throw ValidationException::withMessages([
                    $fieldPrefix => ['La nota para regularizar debe ubicarse entre 4.00 y 6.99.'],
                ]);
            }

            return;
        }

        if ($estado === 'libre' && $nota !== null && ($nota < 1.0 || $nota > 3.99)) {
            throw ValidationException::withMessages([
                $fieldPrefix => ['La nota en condición libre debe ubicarse entre 1.00 y 3.99.'],
            ]);
        }
    }

    public static function calcularVencimientoRegularidad(?CarbonInterface $fechaBase = null): ?string
    {
        $anios = ConfiguracionAcademica::obtener('anios_vigencia_regularidad');

        if ($anios === null || ! is_numeric($anios) || (int) $anios <= 0) {
            return null;
        }

        return ($fechaBase ?? now())->copy()->addYears((int) $anios)->toDateString();
    }
}
