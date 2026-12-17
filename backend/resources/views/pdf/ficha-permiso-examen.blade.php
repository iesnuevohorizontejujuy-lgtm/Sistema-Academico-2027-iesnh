<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha Permiso de Examen</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; margin: 0; }
        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        .grid { width: 100%; border-collapse: collapse; }
        .talon { width: 48%; vertical-align: top; border: 1px solid #374151; padding: 10px; }
        .gap { width: 4%; border: none; }
        .title { font-size: 12px; font-weight: bold; border-bottom: 1px solid #111827; padding-bottom: 4px; margin-bottom: 6px; }
        .meta { margin-bottom: 8px; line-height: 1.4; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.items th, table.items td { border: 1px solid #d1d5db; padding: 4px 5px; text-align: left; }
        table.items th { background: #f3f4f6; font-size: 9px; }
        .sign { margin-top: 16px; border-top: 1px dashed #9ca3af; padding-top: 6px; font-size: 9px; }
    </style>
</head>
<body>
    @foreach($paginas as $indice => $chunk)
        <div class="page">
            <table class="grid">
                <tr>
                    @foreach(['TALÓN ALUMNO', 'TALÓN INSTITUCIÓN'] as $tituloTalon)
                        <td class="talon">
                            <div class="title">IES Nuevo Horizonte — Permiso de Examen ({{ $tituloTalon }})</div>
                            <div class="meta">
                                <div><strong>Convocatoria:</strong> {{ $ficha->convocatoria->nombre }} · Pág. {{ $indice + 1 }}/{{ count($paginas) }}</div>
                                <div><strong>Alumno:</strong> {{ $ficha->apellido }}, {{ $ficha->nombres }} · DNI {{ $ficha->dni }}</div>
                                <div><strong>Carrera:</strong> {{ $ficha->carrera->nombre }} ({{ $ficha->planEstudio->nombre }})</div>
                                <div><strong>Token:</strong> {{ $ficha->public_token }} · <strong>Monto:</strong> ${{ number_format((float) $ficha->monto, 2, ',', '.') }}</div>
                            </div>
                            <table class="items">
                                <thead>
                                    <tr>
                                        <th>Materia</th>
                                        <th>Cond.</th>
                                        <th>Llamado</th>
                                        <th>Fecha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($chunk as $item)
                                        <tr>
                                            <td>{{ $item['materia'] }}</td>
                                            <td>{{ $item['condicion'] }}</td>
                                            <td>{{ $item['llamado'] }}</td>
                                            <td>{{ $item['fecha'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <div class="sign">
                                Emitido: {{ $ficha->paid_at?->format('d/m/Y H:i') ?? $ficha->fecha->format('d/m/Y') }} · Firma / Sello Preceptoría
                            </div>
                        </td>
                        @if($loop->first)
                            <td class="gap"></td>
                        @endif
                    @endforeach
                </tr>
            </table>
        </div>
    @endforeach
</body>
</html>
