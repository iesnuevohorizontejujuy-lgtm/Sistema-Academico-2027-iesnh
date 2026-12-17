<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante de Inscripción a Materias</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        .header { border-bottom: 2px solid #111827; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; }
        .meta { margin-bottom: 14px; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #f3f4f6; }
        .footer { margin-top: 20px; font-size: 10px; color: #4b5563; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">IES Nuevo Horizonte — Comprobante de Inscripción a Materias</div>
        <div>Ciclo Lectivo {{ $orden->ciclo_lectivo }} · Orden {{ $orden->public_token }}</div>
    </div>

    <div class="meta">
        <div><strong>Alumno:</strong> {{ $orden->alumno->apellido }}, {{ $orden->alumno->nombre }} (DNI {{ $orden->alumno->dni }})</div>
        <div><strong>Carrera:</strong> {{ $orden->carrera->nombre }}</div>
        <div><strong>Plan de Estudios:</strong> {{ $orden->planEstudio->nombre }}</div>
        <div><strong>Período:</strong> {{ $orden->periodoInscripcion->nombre }}</div>
        <div>
            <strong>Estado de Pago:</strong> {{ strtoupper($orden->status) }}
            @if($orden->exenta_pago)
                (Exenta: {{ $orden->origen_exencion }})
            @else
                · Monto: ${{ number_format((float) $orden->monto, 2, ',', '.') }} {{ $orden->currency_id }}
            @endif
        </div>
        @if($orden->paid_at)
            <div><strong>Fecha de acreditación:</strong> {{ $orden->paid_at->format('d/m/Y H:i') }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Materia</th>
                <th>Año</th>
                <th>Comisión / Turno</th>
                <th>Tipo</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orden->items as $item)
                <tr>
                    <td>{{ $item->materia->nombre }}</td>
                    <td>{{ $item->materia->anio }}°</td>
                    <td>{{ $item->clase->curso->nombre }} ({{ $item->clase->curso->turno?->value ?? $item->clase->curso->turno }})</td>
                    <td>{{ $item->tipo_inscripcion }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Documento emitido por SGA IES Nuevo Horizonte. Conservá este comprobante para tu respaldo académico.
    </div>
</body>
</html>
