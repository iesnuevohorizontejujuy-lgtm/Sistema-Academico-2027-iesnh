<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Constancia de Alumno Regular</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; line-height: 1.6; }
        .header { border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 24px; }
        .title { font-size: 16px; font-weight: bold; }
        .subtitle { font-size: 11px; color: #4b5563; }
        .content { margin: 20px 0; text-align: justify; }
        .meta { margin-top: 24px; font-size: 11px; color: #374151; border-top: 1px solid #d1d5db; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">IES Nuevo Horizonte — Constancia de Alumno Regular</div>
        <div class="subtitle">San Salvador de Jujuy · Emitido: {{ $emitidoEn }} · Código: {{ $tramite->codigo_seguimiento }}</div>
    </div>

    <div class="content">
        <p>
            Se deja constancia de que <strong>{{ $tramite->alumno->apellido }}, {{ $tramite->alumno->nombre }}</strong>,
            DNI N.º <strong>{{ $tramite->alumno->dni }}</strong>, es estudiante regular del Instituto de Educación Superior
            Nuevo Horizonte en la carrera <strong>{{ $tramite->carrera->nombre }}</strong>
            @if($tramite->planEstudio)
                (Plan {{ $tramite->planEstudio->nombre }})
            @endif
            durante el ciclo lectivo <strong>{{ $cicloLectivo }}</strong>.
        </p>

        @if(! empty($tramite->datos_solicitud['destinatario']))
            <p>
                A pedido de la persona interesada y para ser presentada ante:
                <strong>{{ $tramite->datos_solicitud['destinatario'] }}</strong>.
            </p>
        @else
            <p>
                Se extiende la presente constancia a pedido de la persona interesada para los fines que estime corresponder.
            </p>
        @endif
    </div>

    <div class="meta">
        <div>Documento generado por el Sistema de Gestión Académica IESNH.</div>
        <div>Seguimiento: {{ $tramite->codigo_seguimiento }}</div>
    </div>
</body>
</html>
