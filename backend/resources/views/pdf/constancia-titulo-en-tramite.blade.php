<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Constancia de Título en Trámite</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; line-height: 1.6; }
        .header { border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 24px; }
        .title { font-size: 16px; font-weight: bold; }
        .subtitle { font-size: 11px; color: #4b5563; }
        .content { margin: 20px 0; text-align: justify; }
        .box { border: 1px solid #d1d5db; background: #f9fafb; padding: 10px 12px; margin-top: 16px; font-size: 11px; }
        .meta { margin-top: 24px; font-size: 11px; color: #374151; border-top: 1px solid #d1d5db; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">IES Nuevo Horizonte — Constancia de Título en Trámite</div>
        <div class="subtitle">San Salvador de Jujuy · Emitido: {{ $emitidoEn }} · Código: {{ $tramite->codigo_seguimiento }}</div>
    </div>

    <div class="content">
        <p>
            La Secretaría Académica del Instituto de Educación Superior Nuevo Horizonte deja constancia de que
            <strong>{{ $tramite->alumno->apellido }}, {{ $tramite->alumno->nombre }}</strong>,
            DNI N.º <strong>{{ $tramite->alumno->dni }}</strong>, ha completado el 100% de las obligaciones académicas
            del plan de estudios correspondiente a la carrera <strong>{{ $tramite->carrera->nombre }}</strong>
            @if($tramite->planEstudio)
                ({{ $tramite->planEstudio->nombre }})
            @endif
            y cuenta con legajo documental verificado completo.
        </p>

        <p>
            Su diploma y certificado analítico definitivo se encuentran actualmente en trámite administrativo de emisión.
        </p>

        <div class="box">
            <div><strong>Materias aprobadas:</strong> {{ $situacion['resumen']['aprobadas'] ?? 0 }} / {{ $situacion['resumen']['total_materias'] ?? 0 }}</div>
            <div><strong>Promedio general:</strong> {{ isset($situacion['resumen']['promedio']) && $situacion['resumen']['promedio'] !== null ? number_format((float) $situacion['resumen']['promedio'], 2, ',', '.') : 'S/D' }}</div>
        </div>
    </div>

    <div class="meta">
        <div>Documento generado por el Sistema de Gestión Académica IESNH.</div>
        <div>Seguimiento: {{ $tramite->codigo_seguimiento }}</div>
    </div>
</body>
</html>
