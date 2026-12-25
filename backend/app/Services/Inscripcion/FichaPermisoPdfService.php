<?php

namespace App\Services\Inscripcion;

use App\Models\FichaPermisoExamen;
use Barryvdh\DomPDF\Facade\Pdf;

class FichaPermisoPdfService
{
    public function render(FichaPermisoExamen $ficha): string
    {
        $ficha->loadMissing([
            'alumno',
            'carrera',
            'planEstudio',
            'convocatoria',
            'items.materia',
            'items.mesaExamen',
        ]);

        $items = $ficha->items->isNotEmpty()
            ? $ficha->items->map(static fn ($item): array => [
                'materia' => $item->materia->nombre,
                'anio' => $item->materia?->anio ? "{$item->materia->anio}°" : '',
                'condicion' => strtoupper((string) $item->condicion),
                'llamado' => (string) $item->llamado,
                'fecha' => $item->fecha_examen?->format('d/m/Y') ?? '',
                'dia' => $item->fecha_examen?->format('d') ?? '',
                'mes' => $item->fecha_examen?->format('m') ?? '',
                'aula' => $item->mesaExamen->aula ?? '-',
            ])->values()->all()
            : collect((array) $ficha->materias)->map(static function (array $m): array {
                $fechaRaw = trim((string) ($m['fecha'] ?? ''));
                $dia = '';
                $mes = '';
                $fechaFormatted = $fechaRaw;

                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $fechaRaw, $matches) === 1) {
                    $dia = $matches[3];
                    $mes = $matches[2];
                    $fechaFormatted = "{$matches[3]}/{$matches[2]}/{$matches[1]}";
                } elseif (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})/', $fechaRaw, $matches) === 1) {
                    $dia = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
                    $mes = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
                }

                $anioRaw = trim((string) ($m['anio'] ?? ''));
                $anio = $anioRaw === '' ? '' : (ctype_digit($anioRaw) ? "{$anioRaw}°" : $anioRaw);

                return [
                    'materia' => (string) ($m['materia'] ?? ''),
                    'anio' => $anio,
                    'condicion' => strtoupper((string) ($m['condicion'] ?? '')),
                    'llamado' => (string) ($m['llamado'] ?? ''),
                    'fecha' => $fechaFormatted,
                    'dia' => $dia,
                    'mes' => $mes,
                    'aula' => '-',
                ];
            })->values()->all();

        $paginas = array_chunk($items, 8);

        if ($paginas === []) {
            $paginas = [[]];
        }

        return Pdf::loadView('pdf.ficha-permiso-examen', [
            'ficha' => $ficha,
            'paginas' => $paginas,
        ])->setPaper('a4', 'landscape')->output();
    }
}
