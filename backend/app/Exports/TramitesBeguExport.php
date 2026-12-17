<?php

namespace App\Exports;

use App\Enums\EstadoTramiteAcademico;
use App\Models\TramiteAcademico;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TramitesBeguExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?string $tipoCodigo = null,
        private readonly ?string $estado = null,
    ) {}

    /**
     * @return Collection<int, TramiteAcademico>
     */
    public function collection(): Collection
    {
        $codigos = $this->tipoCodigo !== null ? [$this->tipoCodigo] : ['begu', 'begup'];

        return TramiteAcademico::query()
            ->whereHas('tipoTramite', fn ($query) => $query->whereIn('codigo', $codigos))
            ->when($this->estado !== null, fn ($query) => $query->where('estado', $this->estado))
            ->with(['alumno.localidad', 'carrera', 'tipoTramite'])
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Código Seguimiento',
            'Beneficio',
            'Estado',
            'DNI',
            'Apellido',
            'Nombre',
            'Email',
            'Teléfono',
            'Carrera',
            'Domicilio',
            'Localidad',
            'Línea / Empresa',
            'Tramo / Destino',
            'Fecha Solicitud',
        ];
    }

    /**
     * @param  TramiteAcademico  $row
     * @return list<string>
     */
    public function map(mixed $row): array
    {
        $datos = (array) $row->datos_solicitud;
        $estado = $row->estado instanceof EstadoTramiteAcademico
            ? $row->estado->label()
            : (string) $row->estado;

        return [
            (string) $row->codigo_seguimiento,
            strtoupper((string) ($row->tipoTramite?->codigo ?? '')),
            $estado,
            (string) ($row->alumno?->dni ?? $datos['dni'] ?? ''),
            (string) ($row->alumno?->apellido ?? $datos['apellido'] ?? ''),
            (string) ($row->alumno?->nombre ?? $datos['nombre'] ?? ''),
            (string) ($row->alumno?->email ?? $datos['email'] ?? ''),
            (string) ($row->alumno?->telefono ?? $datos['telefono'] ?? ''),
            (string) ($row->carrera?->nombre ?? $datos['carrera'] ?? ''),
            (string) ($datos['domicilio'] ?? $row->alumno?->domicilio ?? ''),
            (string) ($datos['localidad'] ?? $row->alumno?->localidad?->nombre ?? ''),
            (string) ($datos['linea_transporte'] ?? $datos['empresa_transporte'] ?? ''),
            (string) ($datos['tramo'] ?? ''),
            $row->created_at?->format('Y-m-d H:i') ?? '',
        ];
    }
}
