<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Acta Volante - {{ $asignatura }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.2cm 1.5cm;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10px;
            line-height: 1.3;
            color: #333;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 100%;
            margin: 0 auto;
        }

        /* ── HEADER ────────────────────────────────────────────── */
        .header {
            text-align: center;
            margin-bottom: 8px;
            border-bottom: 2px solid #444;
            padding-bottom: 6px;
        }

        .header img {
            max-width: 100%;
            height: auto;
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
            font-size: 11px;
        }

        .header-meta strong {
            color: #555;
            font-size: 10px;
            text-transform: uppercase;
        }

        .linea-val {
            border-bottom: 1px dotted #999;
            display: inline-block;
            min-width: 80px;
            padding-bottom: 1px;
        }

        .linea-val-larga {
            border-bottom: 1px dotted #999;
            display: inline-block;
            min-width: 140px;
            padding-bottom: 1px;
        }

        /* ── DATOS DE LA MESA ──────────────────────────────────── */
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

        .data-section strong {
            color: #555;
            font-size: 10px;
            text-transform: uppercase;
        }

        .data-inline {
            display: inline-block;
        }

        .data-spacer {
            display: inline-block;
            margin-left: 40px;
        }

        /* ── TABLA DE ALUMNOS ──────────────────────────────────── */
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
            font-size: 9px;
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

        /* ── FOOTER: TRIBUNAL ──────────────────────────────────── */
        .tribunal {
            margin-top: 12px;
            display: table;
            width: 100%;
        }

        .tribunal-item {
            display: table-cell;
            text-align: center;
            width: 33.33%;
            padding: 0 12px;
        }

        .firma-linea {
            border-bottom: 1px solid #333;
            height: 20px;
            margin-bottom: 3px;
        }

        .firma-cargo {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #555;
        }

        /* ── FOOTER: LUGAR + RESUMEN ──────────────────────────── */
        .footer-bottom {
            display: table;
            width: 100%;
            margin-top: 8px;
            padding-top: 6px;
            border-top: 1px solid #ddd;
        }

        .footer-izq {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }

        .footer-der {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding-left: 20px;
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
            font-size: 10px;
            margin-bottom: 3px;
        }

        .resumen-item strong {
            color: #555;
            font-size: 10px;
            text-transform: uppercase;
        }

        .resumen-total {
            margin-top: 4px;
            padding-top: 4px;
            border-top: 1px solid #aaa;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <div class="container">

        @php
            $filasTotales = 20;
            $alumnosArr   = collect($alumnos)->values();
            $total        = $alumnosArr->count();
        @endphp

        {{-- ── HEADER ── --}}
        <div class="header">
            <img src="{{ public_path('EncPermisoExamen.png') }}" alt="Encabezado">
            <div class="title">Acta Volante de Exámenes</div>
            <div class="header-meta">
                <strong>N°:</strong> <span class="linea-val">&nbsp;</span>
                <span style="margin-left: 30px;">
                    <strong>Fecha:</strong> <span class="linea-val">{{ $fecha }}</span>
                </span>
            </div>
        </div>

        {{-- ── DATOS DE LA MESA ── --}}
        <div class="data-section">
            <p>
                <strong>Tecnicatura / Carrera:</strong> {{ $carrera }}
            </p>
            <p>
                <span class="data-inline">
                    <strong>Condición de los Alumnos:</strong> {{ strtoupper($condicion) }}
                </span>
                <span class="data-spacer">
                    <strong>Año:</strong> {{ $anio }}
                </span>
                <span class="data-spacer">
                    <strong>Llamado:</strong> {{ $llamado }}
                </span>
            </p>
            <p>
                <strong>Asignatura:</strong> {{ strtoupper($asignatura) }}
            </p>
        </div>

        {{-- ── TABLA DE ALUMNOS ── --}}
        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width:6%">N°</th>
                    <th rowspan="2" style="width:14%">N° de<br>Documento</th>
                    <th rowspan="2" style="width:38%">Apellido y Nombre</th>
                    <th colspan="3">Calificación</th>
                </tr>
                <tr>
                    <th style="width:14%">Escrito</th>
                    <th style="width:14%">Oral</th>
                    <th style="width:14%">Promedio</th>
                </tr>
            </thead>
            <tbody>
                @for ($i = 0; $i < $filasTotales; $i++)
                    @php $alumno = $alumnosArr[$i] ?? null; @endphp
                    <tr class="row-alumno">
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $alumno ? number_format((int)$alumno['dni'], 0, '', '.') : '' }}</td>
                        <td class="td-nombre">
                            @if ($alumno)
                                {{ strtoupper($alumno['apellido']) }} {{ strtoupper($alumno['nombres']) }}
                            @endif
                        </td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
            </tbody>
        </table>

        {{-- ── TRIBUNAL ── --}}
        <div class="tribunal">
            <div class="tribunal-item">
                <div class="firma-linea"></div>
                <div class="firma-cargo">Presidente</div>
            </div>
            <div class="tribunal-item">
                <div class="firma-linea"></div>
                <div class="firma-cargo">Vocal</div>
            </div>
            <div class="tribunal-item">
                <div class="firma-linea"></div>
                <div class="firma-cargo">Vocal</div>
            </div>
        </div>

        {{-- ── FOOTER ── --}}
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
                <div class="resumen-item resumen-total"><strong>Total de Alumnos:</strong> <span class="linea-val-larga">{{ $total }}</span></div>
            </div>
        </div>

    </div>

</body>

</html>