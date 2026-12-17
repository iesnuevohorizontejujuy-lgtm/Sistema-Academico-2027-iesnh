<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado Analítico</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .header { border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 15px; font-weight: bold; }
        .meta { margin-bottom: 12px; line-height: 1.45; }
        .modulo-title { margin-top: 12px; font-size: 12px; font-weight: bold; background: #e5e7eb; padding: 4px 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; }
        th { background-color: #f9fafb; font-size: 10px; }
        .summary { margin-top: 14px; border-top: 1px solid #9ca3af; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">IES Nuevo Horizonte — Historial Académico / Certificado Analítico</div>
        <div>Emitido: {{ $emitidoEn }}</div>
    </div>

    @if($situacion['carrera'])
        <div class="meta">
            <div><strong>Estudiante:</strong> {{ $situacion['alumno']['apellido'] }}, {{ $situacion['alumno']['nombre'] }} · DNI {{ $situacion['alumno']['dni'] }}</div>
            <div><strong>Carrera:</strong> {{ $situacion['carrera']['nombre'] }}</div>
            <div><strong>Plan de Estudios:</strong> {{ $situacion['carrera']['plan_nombre'] }} (Cohorte {{ $situacion['carrera']['cohorte'] }})</div>
        </div>

        @foreach($situacion['modulos'] as $modulo)
            <div class="modulo-title">{{ $modulo['nombre'] }}</div>
            <table>
                <thead>
                    <tr>
                        <th>Materia</th>
                        <th>Condición</th>
                        <th>Nota</th>
                        <th>Fecha</th>
                        <th>Libro / Folio</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($modulo['materias'] as $materia)
                        <tr>
                            <td>{{ $materia['nombre'] }}</td>
                            <td>{{ $materia['condicion_final'] ?? strtoupper($materia['estado_academico']) }}</td>
                            <td>{{ $materia['nota_final'] !== null ? number_format((float) $materia['nota_final'], 2, ',', '.') : '-' }}</td>
                            <td>{{ $materia['fecha_nota_final'] ?? '-' }}</td>
                            <td>{{ trim(($materia['libro'] ?? '').' / '.($materia['folio'] ?? ''), ' /') ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        <div class="summary">
            <strong>Resumen:</strong>
            Aprobadas {{ $situacion['resumen']['aprobadas'] }} de {{ $situacion['resumen']['total_materias'] }}
            ({{ $situacion['resumen']['porcentaje_avance'] }}%)
            · Promedio: {{ $situacion['resumen']['promedio'] !== null ? number_format((float) $situacion['resumen']['promedio'], 2, ',', '.') : 'S/D' }}
        </div>
    @else
        <p>No se encontró plan de estudios asociado para emitir el certificado analítico.</p>
    @endif
</body>
</html>
