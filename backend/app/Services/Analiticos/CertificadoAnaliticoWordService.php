<?php

namespace App\Services\Analiticos;

use App\Models\Alumno;
use Illuminate\Support\Carbon;
use RuntimeException;
use ZipArchive;

class CertificadoAnaliticoWordService
{
    public function __construct(private readonly SituacionAcademicaService $situacionAcademicaService) {}

    public function render(Alumno $alumno, int $carreraId): string
    {
        return $this->generar($this->situacionAcademicaService->obtenerParaAlumno($alumno, $carreraId));
    }

    /** @param array<string, mixed> $situacion */
    public function generar(array $situacion): string
    {
        $fecha = now()->locale('es');
        $contenido = $this->encabezado();

        if ($situacion['carrera'] === null) {
            $contenido .= $this->parrafo('No se encontró plan de estudios asociado para emitir el certificado analítico.');
        } else {
            $alumno = $situacion['alumno'];
            $contenido .= $this->parrafo('ALUMNO: '.mb_strtoupper($alumno['apellido'].', '.$alumno['nombre']), true, '111111', 'left', 'top', 100);
            $contenido .= $this->parrafo('D.N.I.: '.$alumno['dni'], true, '111111', 'left', null, 100);
            $contenido .= $this->parrafo('FECHA DE EMISIÓN: '.$fecha->format('d/m/Y'), true, '111111', 'left', 'bottom', 180);
            $contenido .= $this->parrafo('Carrera: '.$situacion['carrera']['nombre'], true, '1A4A8A');
            $contenido .= $this->tablaMaterias($situacion['modulos']);
            $contenido .= $this->parrafo('Certificado extendido en la ciudad de San Salvador de Jujuy, a los '.$fecha->format('d').' días del mes de '.$fecha->translatedFormat('F').' de '.$fecha->format('Y').'.', espacioAntes: 975);
        }

        $documento = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><w:body>'
            .$contenido.'<w:sectPr><w:pgSz w:w="12240" w:h="18720"/><w:pgMar w:top="850" w:right="850" w:bottom="850" w:left="850"/></w:sectPr></w:body></w:document>';

        $archivo = tempnam(sys_get_temp_dir(), 'analitico_');
        if ($archivo === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal del analítico.');
        }

        try {
            $zip = new ZipArchive;
            if ($zip->open($archivo, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo generar el documento Word.');
            }
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
            $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rIdLogo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/logo.png"/></Relationships>');
            $zip->addFromString('word/document.xml', $documento);
            $zip->addFile(public_path('iesnhLogo2.png'), 'word/media/logo.png');
            if (! $zip->close()) {
                throw new RuntimeException('No se pudo finalizar el documento Word.');
            }
            $resultado = file_get_contents($archivo);
            if ($resultado === false) {
                throw new RuntimeException('No se pudo leer el documento Word.');
            }

            return $resultado;
        } finally {
            @unlink($archivo);
        }
    }

    private function encabezado(): string
    {
        [$anchoOriginal, $altoOriginal] = getimagesize(public_path('iesnhLogo2.png'));
        $anchoLogo = 914400;
        $altoLogo = (int) round($anchoLogo * $altoOriginal / $anchoOriginal);
        $imagen = '<w:p><w:r><w:drawing><wp:inline><wp:extent cx="'.$anchoLogo.'" cy="'.$altoLogo.'"/><wp:docPr id="1" name="Logo institucional"/><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr id="0" name="logo.png"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="rIdLogo"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$anchoLogo.'" cy="'.$altoLogo.'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';
        $titulo = $this->parrafo('INSTITUTO DE EDUCACIÓN SUPERIOR NUEVO HORIZONTE', true, '1A4A8A', 'center')
            .$this->parrafo('CONSTANCIA ANALÍTICA', true, '333333', 'center');
        $detalle = $this->parrafo('S. S. de Jujuy, Jujuy, Argentina', false, '111111', 'right')
            .$this->parrafo('Res. Min. N° 2730-E/S-23', false, '111111', 'right');

        return '<w:tbl><w:tblPr><w:tblW w:w="10540" w:type="dxa"/><w:tblLayout w:type="fixed"/><w:tblCellMar><w:left w:w="20" w:type="dxa"/><w:right w:w="20" w:type="dxa"/></w:tblCellMar></w:tblPr><w:tblGrid><w:gridCol w:w="2500"/><w:gridCol w:w="5540"/><w:gridCol w:w="2500"/></w:tblGrid><w:tr>'
            .$this->celda($imagen, 2500).$this->celda($titulo, 5540).$this->celda($detalle, 2500)
            .'</w:tr></w:tbl>';
    }

    /** @param array<int, array<string, mixed>> $modulos */
    private function tablaMaterias(array $modulos): string
    {
        $anchos = [450, 3300, 1300, 650, 1100, 1500, 1700];
        $cabeceras = ['N°', 'ESPACIO CURRICULAR', 'RÉGIMEN', 'NOTA', 'FECHA', 'CONDICIÓN', 'EQUIVALENCIA'];
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="0" w:type="auto"/><w:tblBorders><w:top w:val="single" w:sz="4"/><w:left w:val="single" w:sz="4"/><w:bottom w:val="single" w:sz="4"/><w:right w:val="single" w:sz="4"/><w:insideH w:val="single" w:sz="4"/><w:insideV w:val="single" w:sz="4"/></w:tblBorders></w:tblPr><w:tr><w:trPr><w:tblHeader/><w:trHeight w:val="400" w:hRule="atLeast"/></w:trPr>';
        foreach ($cabeceras as $indice => $cabecera) {
            $xml .= $this->celda($this->parrafo($cabecera, true, '111111', 'center'), $anchos[$indice], true, false, true);
        }
        $xml .= '</w:tr>';
        $contador = 1;
        foreach ($modulos as $modulo) {
            foreach ($modulo['materias'] as $indice => $materia) {
                $valores = [
                    (string) $contador,
                    mb_strtoupper($materia['nombre']),
                    mb_strtoupper($materia['regimen'] ?? '-'),
                    $materia['nota_final'] !== null ? number_format((float) $materia['nota_final'], 2, ',', '.') : '-',
                    $materia['fecha_nota_final'] ? Carbon::parse($materia['fecha_nota_final'])->format('d/m/Y') : '-',
                    mb_strtoupper($materia['condicion_final'] ?? 'Adeuda'),
                    '-',
                ];
                $xml .= '<w:tr><w:trPr><w:trHeight w:val="400" w:hRule="atLeast"/></w:trPr>';
                foreach ($valores as $columna => $valor) {
                    $alineacion = $columna === 1 ? 'left' : 'center';
                    $xml .= $this->celda($this->parrafo($valor, false, '111111', $alineacion), $anchos[$columna], false, $indice === 0 && $contador > 1, true);
                }
                $xml .= '</w:tr>';
                $contador++;
            }
        }

        return $xml.'</w:tbl>';
    }

    private function celda(string $contenido, int $ancho, bool $cabecera = false, bool $separador = false, bool $centrarVertical = false): string
    {
        return '<w:tc><w:tcPr><w:tcW w:w="'.$ancho.'" w:type="dxa"/>'
            .($cabecera ? '<w:shd w:fill="F2F2F2"/>' : '')
            .($separador ? '<w:tcBorders><w:top w:val="single" w:sz="18" w:color="000000"/></w:tcBorders>' : '')
            .($centrarVertical ? '<w:vAlign w:val="center"/>' : '')
            .'</w:tcPr>'.$contenido.'</w:tc>';
    }

    private function parrafo(string $texto, bool $negrita = false, string $color = '111111', string $alineacion = 'left', ?string $borde = null, int $espacioDespues = 80, int $espacioAntes = 0): string
    {
        $texto = htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $bordeXml = match ($borde) {
            'top' => '<w:pBdr><w:top w:val="single" w:sz="4" w:space="8" w:color="CCCCCC"/></w:pBdr>',
            'bottom' => '<w:pBdr><w:bottom w:val="single" w:sz="12" w:space="8" w:color="000000"/></w:pBdr>',
            default => '',
        };

        return '<w:p><w:pPr>'.$bordeXml.'<w:spacing w:before="'.$espacioAntes.'" w:after="'.$espacioDespues.'"/><w:jc w:val="'.$alineacion.'"/></w:pPr><w:r><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial"/><w:sz w:val="18"/><w:color w:val="'.$color.'"/>'.($negrita ? '<w:b/>' : '').'</w:rPr><w:t xml:space="preserve">'.$texto.'</w:t></w:r></w:p>';
    }
}
