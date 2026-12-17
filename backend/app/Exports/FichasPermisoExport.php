<?php

namespace App\Exports;

use App\Models\FichaPermisoExamen;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class FichasPermisoExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?int $convocatoriaId = null,
    ) {}

    /**
     * @return Collection<int, FichaPermisoExamen>
     */
    public function collection(): Collection
    {
        return FichaPermisoExamen::query()
            ->when($this->convocatoriaId !== null, fn ($query) => $query->where('convocatoria_id', $this->convocatoriaId))
            ->with(['carrera', 'convocatoria', 'items.materia'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Token',
            'DNI',
            'Apellido',
            'Nombres',
            'Carrera',
            'Convocatoria',
            'Estado',
            'Monto',
            'Materias',
            'Fecha Pago',
        ];
    }

    /**
     * @param  FichaPermisoExamen  $row
     * @return list<string>
     */
    public function map(mixed $row): array
    {
        $materias = $row->items->isNotEmpty()
            ? $row->items->map(static fn ($item): string => "{$item->materia->nombre} ({$item->condicion})")->implode(' | ')
            : collect((array) $row->materias)->pluck('materia')->implode(' | ');

        return [
            (string) $row->public_token,
            (string) $row->dni,
            (string) $row->apellido,
            (string) $row->nombres,
            (string) ($row->carrera?->nombre ?? ''),
            (string) ($row->convocatoria?->nombre ?? ''),
            (string) $row->status,
            number_format((float) $row->monto, 2, '.', ''),
            $materias,
            $row->paid_at?->format('Y-m-d H:i') ?? '',
        ];
    }
}
