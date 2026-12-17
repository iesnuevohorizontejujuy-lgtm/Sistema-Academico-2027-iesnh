<?php

namespace App\Exports;

use App\Models\Materia;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PlantillaHistoriaAcademicaExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function __construct(
        private readonly int $planEstudioId,
    ) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'dni',
            'materia_codigo',
            'materia_nombre',
            'condicion_final',
            'nota_final',
            'fecha_nota_final',
            'libro',
            'folio',
        ];
    }

    /**
     * @return list<list<string|null>>
     */
    public function array(): array
    {
        return Materia::query()
            ->where('activa', true)
            ->whereHas('modulo', fn ($query) => $query->where('plan_estudio_id', $this->planEstudioId))
            ->orderBy('anio')
            ->orderBy('orden')
            ->orderBy('id')
            ->get()
            ->map(static fn (Materia $materia): array => [
                '',
                $materia->codigo,
                $materia->nombre,
                'Examen Final',
                '',
                '',
                '',
                '',
            ])
            ->all();
    }
}
