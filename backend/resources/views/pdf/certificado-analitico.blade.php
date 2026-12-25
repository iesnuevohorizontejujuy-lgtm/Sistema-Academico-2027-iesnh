<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Constancia analítica</title>
    <style>
        @page { margin: 1.5cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; line-height: 1.4; }
        .header-table { width: 102%; border: none; margin-bottom: 20px; table-layout: fixed; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .header-logo { width: 75px; }
        .header-instituto { font-size: 10px; font-weight: bold; color: #1a4a8a; text-transform: uppercase; margin: 0; text-align: center; white-space: nowrap; }
        .constancia-analitica { margin: 4px 0 0; font-size: 10px; font-weight: bold; text-transform: uppercase; text-align: center; color: #333; }
        .header-subtitulo { font-size: 9px; color: #555; margin-top: 3px; }
        .header-detalle { padding-left: 15px !important; text-align: right; }
        .meta { margin-bottom: 15px; padding: 10px 0; border-top: 1px solid #ccc; border-bottom: 2px solid #000; }
        table.datos { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.datos th, table.datos td { border: 1px solid #666; padding: 5px; }
        table.datos th { background: #f2f2f2; text-align: center; font-weight: bold; text-transform: uppercase; font-size: 9px; }
        .separador-modulo td { border-top: 3px solid #000 !important; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .footer-text { margin-top: 65px; font-size: 10px; font-style: italic; text-align: right; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td width="105"><img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('iesnhLogo2.png'))) }}" class="header-logo" alt="Logo"></td>
            <td><div class="header-instituto">Instituto de Educación Superior Nuevo Horizonte</div><p class="constancia-analitica">Constancia analítica</p></td>
            <td width="105" class="header-detalle"><div class="header-subtitulo">S. S. de Jujuy, Jujuy, Argentina</div><div class="header-subtitulo">Res. Min. N° 2730-E/S-23</div></td>
        </tr>
    </table>

    @if($situacion['carrera'])
        @php
            $fechaEmisionTexto = is_string($emitidoEn ?? null) && str_contains($emitidoEn, ' ')
                ? explode(' ', trim($emitidoEn))[0]
                : (string) ($emitidoEn ?? now()->format('d/m/Y'));

            try {
                $fechaEmision = \Illuminate\Support\Carbon::createFromFormat('!d/m/Y', $fechaEmisionTexto)->locale('es');
            } catch (\Throwable) {
                $fechaEmision = now()->locale('es');
            }

            $contador = 1;
        @endphp
        <div class="meta">
            <strong>ALUMNO:</strong> <span style="text-transform: uppercase;">{{ $situacion['alumno']['apellido'] }}, {{ $situacion['alumno']['nombre'] }}</span><br>
            <strong>D.N.I.:</strong> {{ $situacion['alumno']['dni'] }}<br>
            <strong>FECHA DE EMISIÓN:</strong> {{ $fechaEmisionTexto }}
        </div>

        <h3 style="margin: 10px 0 5px; color: #1a4a8a;">Carrera: {{ $situacion['carrera']['nombre'] }}</h3>
        <table class="datos">
            <thead>
                <tr><th width="4%">N°</th><th>Espacio curricular</th><th width="12%">Régimen</th><th width="8%">Nota</th><th width="12%">Fecha</th><th width="14%">Condición</th><th width="18%">Equivalencia</th></tr>
            </thead>
            <tbody>
                @foreach($situacion['modulos'] as $modulo)
                    @foreach($modulo['materias'] as $materia)
                        <tr class="{{ $loop->first && $contador > 1 ? 'separador-modulo' : '' }}">
                            <td class="center">{{ $contador++ }}</td>
                            <td style="text-transform: uppercase;">{{ $materia['nombre'] }}</td>
                            <td class="center">{{ mb_strtoupper($materia['regimen'] ?? '-') }}</td>
                            <td class="center bold">{{ $materia['nota_final'] !== null ? number_format((float) $materia['nota_final'], 2, ',', '.') : '-' }}</td>
                            <td class="center">{{ $materia['fecha_nota_final'] ? \Illuminate\Support\Carbon::parse($materia['fecha_nota_final'])->format('d/m/Y') : '-' }}</td>
                            <td class="center">{{ mb_strtoupper($materia['condicion_final'] ?? 'Adeuda') }}</td>
                            <td class="center">-</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        <div class="footer-text">
            Certificado extendido en la ciudad de San Salvador de Jujuy, a los {{ $fechaEmision->format('d') }} días del mes de {{ $fechaEmision->translatedFormat('F') }} de {{ $fechaEmision->format('Y') }}.
        </div>
    @else
        <p>No se encontró plan de estudios asociado para emitir el certificado analítico.</p>
    @endif
</body>
</html>
