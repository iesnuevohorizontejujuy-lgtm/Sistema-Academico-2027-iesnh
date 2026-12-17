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
                'condicion' => strtoupper($item->condicion),
                'llamado' => $item->llamado,
                'fecha' => $item->fecha_examen?->format('d/m/Y') ?? '-',
                'aula' => $item->mesaExamen->aula ?? '-',
            ])->values()->all()
            : collect((array) $ficha->materias)->map(static fn (array $m): array => [
                'materia' => (string) ($m['materia'] ?? ''),
                'condicion' => strtoupper((string) ($m['condicion'] ?? '')),
                'llamado' => (string) ($m['llamado'] ?? ''),
                'fecha' => (string) ($m['fecha'] ?? '-'),
                'aula' => '-',
            ])->values()->all();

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
