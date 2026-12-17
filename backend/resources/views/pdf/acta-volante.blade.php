<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Acta Volante - {{ $acta->materia_nombre }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.2cm 1.5cm;
        }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10px;
            line-height: 1.3;
            color: #222;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 100%;
            margin: 0 auto;
        }

        .page-break {
            page-break-after: always;
        }

        .header {
            text-align: center;
            margin-bottom: 8px;
            border-bottom: 2px solid #444;
            padding-bottom: 6px;
        }

        .header img {
            max-width: 100%;
            max-height: 85px;
            height: auto;
            margin-bottom: 4px;
        }

        .header-fallback {
            font-size: 11px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .title {
            font-weight: bold;
            font-size: 14px;
            color: #000;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-meta {
            margin-top: 4px;
            font-size: 10.5px;
        }

        .header-meta strong {
            color: #555;
            font-size: 9.5px;
            text-transform: uppercase;
        }

        .linea-val {
            border-bottom: 1px dotted #999;
            display: inline-block;
            min-width: 75px;
            padding-bottom: 1px;
        }

        .linea-val-larga {
            border-bottom: 1px dotted #999;
            display: inline-block;
            min-width: 140px;
            padding-bottom: 1px;
        }

        .data-section {
            margin-bottom: 6px;
            background-color: #f9f9f9;
            padding: 6px 12px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }

        .data-section p {
            margin: 2px 0;
            border-bottom: 1px dotted #ccc;
            padding-bottom: 3px;
        }

        .data-section p:last-child {
            border-bottom: none;
        }

        .data-section strong {
            color: #555;
            font-size: 9.5px;
            text-transform: uppercase;
        }

        .data-inline {
            display: inline-block;
        }

        .data-spacer {
            display: inline-block;
            margin-left: 26px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            table-layout: fixed;
        }

        th, td {
            border: 1px solid #666;
            padding: 3px 4px;
            text-align: center;
            word-wrap: break-word;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
        }

        tbody tr:nth-child(even) {
            background-color: #fafafa;
        }

        .td-nombre {
            text-align: left;
            padding-left: 8px;
        }

        .row-alumno {
            height: 19px;
        }

        .tribunal {
            margin-top: 12px;
            display: table;
            width: 100%;
        }

        .tribunal-item {
            display: table-cell;
            text-align: center;
            width: 33.33%;
            padding: 0 10px;
            vertical-align: top;
        }

        .firma-linea {
            border-bottom: 1px solid #333;
            height: 18px;
            margin-bottom: 3px;
        }

        .firma-cargo {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #555;
        }

        .firma-docente {
            font-size: 8px;
            color: #374151;
            margin-top: 2px;
        }

        .footer-bottom {
            display: table;
            width: 100%;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px solid #ddd;
        }

        .footer-izq {
            display: table-cell;
            width: 52%;
            vertical-align: top;
        }

        .footer-der {
            display: table-cell;
            width: 48%;
            vertical-align: top;
            padding-left: 16px;
        }

        .lugar-fecha {
            font-size: 10px;
            margin-bottom: 8px;
        }

        .copias {
            font-size: 9px;
        }

        .copia-item {
            display: inline-block;
            margin-right: 10px;
        }

        .checkbox {
            display: inline-block;
            width: 10px;
            height: 10px;
            border: 1.5px solid #333;
            vertical-align: middle;
            margin-right: 3px;
        }

        .resumen-item {
            font-size: 9.5px;
            margin-bottom: 3px;
        }

        .resumen-item strong {
            color: #555;
            font-size: 9px;
            text-transform: uppercase;
        }

        .resumen-total {
            margin-top: 4px;
            padding-top: 4px;
            border-top: 1px solid #aaa;
            font-weight: bold;
        }

        .trazabilidad {
            margin-top: 6px;
            font-size: 7.5px;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $filasPorHoja = 20;
        $alumnosColeccion = collect($incluidos)->values();
        $totalAlumnos = $alumnosColeccion->count();
        $paginas = $totalAlumnos > 0 ? $alumnosColeccion->chunk($filasPorHoja) : collect([collect()]);
        $totalPaginas = $paginas->count();

        $aniosMap = [
            1 => 'PRIMERO',
            2 => 'SEGUNDO',
            3 => 'TERCERO',
            4 => 'CUARTO',
        ];
        $anioLabel = $aniosMap[(int) $acta->materia_anio] ?? (string) $acta->materia_anio;
        $condicionLabel = mb_strtoupper((string) $acta->condicion, 'UTF-8');
        $bannerPath = public_path('EncPermisoExamen.png');
        $tieneBanner = file_exists($bannerPath);

        $presidenteNombre = $acta->mesaExamen?->presidente
            ? mb_strtoupper("{$acta->mesaExamen->presidente->apellido}, {$acta->mesaExamen->presidente->nombre}", 'UTF-8')
            : null;
        $vocal1Nombre = $acta->mesaExamen?->vocal1
            ? mb_strtoupper("{$acta->mesaExamen->vocal1->apellido}, {$acta->mesaExamen->vocal1->nombre}", 'UTF-8')
            : null;
        $vocal2Nombre = $acta->mesaExamen?->vocal2
            ? mb_strtoupper("{$acta->mesaExamen->vocal2->apellido}, {$acta->mesaExamen->vocal2->nombre}", 'UTF-8')
            : null;
    @endphp

    @foreach ($paginas as $pageIndex => $pagina)
        @php
            $paginaValores = $pagina->values();
            $offset = $pageIndex * $filasPorHoja;
        @endphp

        <div class="container {{ ! $loop->last ? 'page-break' : '' }}">
            <div class="header">
                @if ($tieneBanner)
                    <img src="{{ $bannerPath }}" alt="Encabezado IES Nuevo Horizonte">
                @else
                    <div class="header-fallback">
                        INSTITUTO DE EDUCACIÓN SUPERIOR NUEVO HORIZONTE — SAN SALVADOR DE JUJUY
                    </div>
                @endif
                <div class="title">Acta Volante de Exámenes</div>
                <div class="header-meta">
                    <strong>N°:</strong> <span class="linea-val">{{ $acta->folio ? "L{$acta->libro}-F{$acta->folio}" : '' }}</span>
                    <span style="margin-left: 24px;">
                        <strong>Fecha:</strong> <span class="linea-val">{{ $fecha }}</span>
                    </span>
                    @if ($totalPaginas > 1)
                        <span style="margin-left: 24px;">
                            <strong>Hoja:</strong> {{ $pageIndex + 1 }} / {{ $totalPaginas }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="data-section">
                <p>
                    <strong>Tecnicatura / Carrera:</strong> {{ mb_strtoupper((string) $acta->carrera_nombre, 'UTF-8') }}
                </p>
                <p>
                    <span class="data-inline">
                        <strong>Condición de los Alumnos:</strong> {{ $condicionLabel }}
                    </span>
                    <span class="data-spacer">
                        <strong>Año:</strong> {{ $anioLabel }} ({{ $acta->ciclo_lectivo }})
                    </span>
                    <span class="data-spacer">
                        <strong>Llamado:</strong> {{ $acta->llamado }}
                    </span>
                </p>
                <p>
                    <strong>Asignatura:</strong> {{ mb_strtoupper((string) $acta->materia_nombre, 'UTF-8') }}
                </p>
            </div>

            <table>
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 6%;">N°</th>
                        <th rowspan="2" style="width: 15%;">N° de<br>Documento</th>
                        <th rowspan="2" style="width: 37%;">Apellido y Nombre</th>
                        <th colspan="3">Calificación</th>
                    </tr>
                    <tr>
                        <th style="width: 14%;">Escrito</th>
                        <th style="width: 14%;">Oral</th>
                        <th style="width: 14%;">Promedio</th>
                    </tr>
                </thead>
                <tbody>
                    @for ($i = 0; $i < $filasPorHoja; $i++)
                        @php
                            $alumno = $paginaValores->get($i);
                            $numeroOrden = $offset + $i + 1;
                            $dniDisplay = '';
                            if ($alumno !== null) {
                                $digitos = preg_replace('/\D/', '', (string) $alumno->dni) ?: '';
                                $dniDisplay = $digitos !== '' ? number_format((int) $digitos, 0, '', '.') : (string) $alumno->dni;
                            }
                        @endphp
                        <tr class="row-alumno">
                            <td>{{ str_pad((string) $numeroOrden, 2, '0', STR_PAD_LEFT) }}</td>
                            <td>{{ $dniDisplay }}</td>
                            <td class="td-nombre">
                                @if ($alumno !== null)
                                    {{ mb_strtoupper("{$alumno->apellido}, {$alumno->nombres}", 'UTF-8') }}
                                @endif
                            </td>
                            <td></td>
                            <td></td>
                            <td>
                                @if ($alumno !== null && $alumno->nota_snapshot !== null)
                                    {{ number_format((float) $alumno->nota_snapshot, 2, ',', '.') }}
                                @endif
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div class="tribunal">
                <div class="tribunal-item">
                    <div class="firma-linea"></div>
                    <div class="firma-cargo">Presidente</div>
                    @if ($presidenteNombre)
                        <div class="firma-docente">{{ $presidenteNombre }}</div>
                    @endif
                </div>
                <div class="tribunal-item">
                    <div class="firma-linea"></div>
                    <div class="firma-cargo">Vocal</div>
                    @if ($vocal1Nombre)
                        <div class="firma-docente">{{ $vocal1Nombre }}</div>
                    @endif
                </div>
                <div class="tribunal-item">
                    <div class="firma-linea"></div>
                    <div class="firma-cargo">Vocal</div>
                    @if ($vocal2Nombre)
                        <div class="firma-docente">{{ $vocal2Nombre }}</div>
                    @endif
                </div>
            </div>

            <div class="footer-bottom">
                <div class="footer-izq">
                    <p class="lugar-fecha">San Salvador de Jujuy, {{ $fechaLarga }}.</p>
                    <div class="copias">
                        <span class="copia-item"><span class="checkbox"></span> Original</span>
                        <span class="copia-item"><span class="checkbox"></span> Duplicado</span>
                        <span class="copia-item"><span class="checkbox"></span> Triplicado</span>
                    </div>
                </div>
                <div class="footer-der">
                    <div class="resumen-item"><strong>Aprobados:</strong> <span class="linea-val-larga">&nbsp;</span></div>
                    <div class="resumen-item"><strong>Aplazados:</strong> <span class="linea-val-larga">&nbsp;</span></div>
                    <div class="resumen-item"><strong>Ausentes:</strong> <span class="linea-val-larga">&nbsp;</span></div>
                    <div class="resumen-item resumen-total"><strong>Total de Alumnos:</strong> <span class="linea-val-larga">{{ $totalAlumnos }}</span></div>
                </div>
            </div>

            <div class="trazabilidad">
                Acta v{{ $acta->version }} · Libro: {{ $acta->libro ?? '-' }} · Folio: {{ $acta->folio ?? '-' }} · UUID: {{ $acta->uuid }} · Emitida: {{ $emitidoEn }}
            </div>
        </div>
    @endforeach
</body>
</html>
