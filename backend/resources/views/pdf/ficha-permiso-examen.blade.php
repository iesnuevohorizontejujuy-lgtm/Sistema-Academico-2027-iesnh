<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha Permiso de Examen</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 8mm 8mm 8mm;
        }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 8px;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        .page {
            page-break-after: always;
        }

        .page:last-child {
            page-break-after: auto;
        }

        .sheet {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .talon-left {
            width: 50%;
            vertical-align: top;
            padding-right: 6mm;
            border-right: 1px dashed #9ca3af;
        }

        .talon-right {
            width: 50%;
            vertical-align: top;
            padding-left: 6mm;
        }

        .banner {
            width: 100%;
            margin-bottom: 3px;
        }

        .banner img {
            width: 100%;
            height: auto;
            display: block;
        }

        .banner-fallback {
            width: 100%;
            background-color: #e3f0f8;
            padding: 8px 10px;
            text-align: right;
            font-size: 9px;
            font-weight: bold;
            color: #0b4a6f;
            letter-spacing: 0.4px;
            box-sizing: border-box;
        }

        .title {
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #111827;
            padding: 4px 0 4px 0;
            border-bottom: 1.2px solid #1f2937;
            margin-bottom: 7px;
        }

        .student-box {
            background-color: #f6f6f6;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 5px 8px;
            margin-bottom: 8px;
        }

        .student-row {
            font-size: 7.5px;
            line-height: 1.45;
            padding: 2px 0;
            border-bottom: 1px dotted #d1d5db;
        }

        .student-row-last {
            border-bottom: none;
            padding-bottom: 0;
        }

        .student-label {
            font-weight: bold;
            text-transform: uppercase;
            color: #374151;
            font-size: 7px;
        }

        .student-spacer {
            display: inline-block;
            width: 14px;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.items th,
        table.items td {
            border: 1px solid #4b5563;
            padding: 3px 4px;
            font-size: 7.5px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        table.items th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            color: #1f2937;
            font-size: 7px;
            line-height: 1.2;
        }

        table.items tbody tr {
            height: 19px;
        }

        .col-center {
            text-align: center;
        }

        .col-left {
            text-align: left;
        }

        .important-box {
            border: 1px solid #374151;
            padding: 5px 7px;
            margin-top: 8px;
            font-size: 7.2px;
            line-height: 1.35;
            color: #1f2937;
        }

        table.footer {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
        }

        .footer-left {
            width: 54%;
            vertical-align: bottom;
            font-size: 7.5px;
            color: #111827;
        }

        .footer-right {
            width: 46%;
            vertical-align: bottom;
            padding-left: 12px;
        }

        .signature-line {
            border-top: 1px solid #222222;
            padding-top: 3px;
            text-align: center;
            font-size: 6.8px;
            font-weight: bold;
            text-transform: uppercase;
            color: #374151;
        }

        .page-indicator {
            margin-left: 6px;
            color: #6b7280;
            font-size: 6.8px;
        }
    </style>
</head>
<body>
    @php
        $bannerPath = public_path('EncPermisoExamen.png');
        $tieneBanner = file_exists($bannerPath);
        $anioFicha = $ficha->convocatoria?->anio ?? $ficha->fecha?->year ?? now()->year;
        $dniDigitos = preg_replace('/\D/', '', (string) $ficha->dni) ?: '';
        $dniFormateado = $dniDigitos !== '' ? number_format((int) $dniDigitos, 0, '', '.') : (string) $ficha->dni;
        $telefono = $ficha->telefono ?: ($ficha->alumno?->telefono ?: '');
        $totalPaginas = count($paginas);
    @endphp

    @foreach ($paginas as $indice => $chunk)
        @php
            $filas = array_values((array) $chunk);
            $offset = $indice * 8;
        @endphp
        <div class="page">
            <table class="sheet">
                <tr>
                    @foreach (['left', 'right'] as $lado)
                        <td class="talon-{{ $lado }}">
                            <div class="banner">
                                @if ($tieneBanner)
                                    <img src="{{ $bannerPath }}" alt="Encabezado IES Nuevo Horizonte">
                                @else
                                    <div class="banner-fallback">IES NUEVO HORIZONTE</div>
                                @endif
                            </div>

                            <div class="title">FICHA PERMISO DE EXAMEN {{ $anioFicha }}</div>

                            <div class="student-box">
                                <div class="student-row">
                                    <span class="student-label">TECNICATURA / CARRERA:</span> {{ $ficha->carrera?->nombre ?? '' }}
                                </div>
                                <div class="student-row">
                                    <span class="student-label">APELLIDO Y NOMBRES:</span> {{ $ficha->apellido }}, {{ $ficha->nombres }}
                                </div>
                                <div class="student-row student-row-last">
                                    <span class="student-label">D.N.I. N°:</span> {{ $dniFormateado }}<span class="student-spacer"></span><span class="student-label">TELÉFONO:</span> {{ $telefono }}
                                </div>
                            </div>

                            <table class="items">
                                <thead>
                                    <tr>
                                        <th rowspan="2" style="width: 6%;">N°</th>
                                        <th rowspan="2" style="width: 39%;">ESPACIO CURRICULAR</th>
                                        <th rowspan="2" style="width: 11%;">AÑO</th>
                                        <th colspan="2" style="width: 22%;">CONDICIÓN</th>
                                        <th colspan="2" style="width: 22%;">FECHA EXAMEN</th>
                                    </tr>
                                    <tr>
                                        <th style="width: 11%;">REGULAR</th>
                                        <th style="width: 11%;">LIBRE</th>
                                        <th style="width: 11%;">DÍA</th>
                                        <th style="width: 11%;">MES</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @for ($i = 0; $i < 8; $i++)
                                        @php
                                            $item = $filas[$i] ?? null;
                                            $cond = $item !== null ? strtoupper(trim((string) ($item['condicion'] ?? ''))) : '';
                                            $esRegular = $cond !== '' && str_starts_with($cond, 'REG');
                                            $esLibre = $cond !== '' && str_starts_with($cond, 'LIB');
                                            $anioRaw = $item !== null ? trim((string) ($item['anio'] ?? '')) : '';
                                            $anioCol = $anioRaw === '' ? '' : (ctype_digit($anioRaw) ? "{$anioRaw}°" : $anioRaw);

                                            $diaCol = $item !== null ? (string) ($item['dia'] ?? '') : '';
                                            $mesCol = $item !== null ? (string) ($item['mes'] ?? '') : '';
                                            if ($item !== null && $diaCol === '' && $mesCol === '') {
                                                $fechaRaw = trim((string) ($item['fecha'] ?? ''));
                                                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $fechaRaw, $m) === 1) {
                                                    $diaCol = $m[3];
                                                    $mesCol = $m[2];
                                                } elseif (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})/', $fechaRaw, $m) === 1) {
                                                    $diaCol = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                                                    $mesCol = str_pad($m[2], 2, '0', STR_PAD_LEFT);
                                                }
                                            }
                                        @endphp
                                        <tr>
                                            <td class="col-center">{{ $offset + $i + 1 }}</td>
                                            <td class="col-left">{{ $item !== null ? ($item['materia'] ?? '') : '' }}</td>
                                            <td class="col-center">{{ $anioCol }}</td>
                                            <td class="col-center">{{ $esRegular ? 'X' : '' }}</td>
                                            <td class="col-center">{{ $esLibre ? 'X' : '' }}</td>
                                            <td class="col-center">{{ $diaCol }}</td>
                                            <td class="col-center">{{ $mesCol }}</td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>

                            <div class="important-box">
                                <strong>IMPORTANTE:</strong> La inscripción debe ajustarse estrictamente al <strong>RÉGIMEN DE CORRELATIVIDADES</strong> y a las fechas publicadas por la institución. Caso contrario, la inscripción no tendrá validez en los espacios que no cumplan los requisitos.
                            </div>

                            <table class="footer">
                                <tr>
                                    <td class="footer-left">
                                        <strong>Fecha de presentación:</strong> ........ / ........ / {{ $anioFicha }}
                                        @if ($totalPaginas > 1)
                                            <span class="page-indicator">Pág. {{ $indice + 1 }}/{{ $totalPaginas }}</span>
                                        @endif
                                    </td>
                                    <td class="footer-right">
                                        <div class="signature-line">FIRMA / SELLO DE RECEPCIÓN</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    @endforeach
                </tr>
            </table>
        </div>
    @endforeach
</body>
</html>
