<?php

namespace Database\Seeders;

use App\Models\TipoTramite;
use Illuminate\Database\Seeder;

class TiposTramiteSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            [
                'codigo' => 'begu',
                'nombre' => 'Boleto Estudiantil Gratuito Universal (BEGU)',
                'descripcion' => 'Solicitud de beneficio de transporte urbano municipal.',
                'requiere_pago' => false,
                'monto' => 0,
                'requiere_legajo_completo' => false,
                'requiere_plan_completo' => false,
                'activo' => true,
            ],
            [
                'codigo' => 'begup',
                'nombre' => 'Boleto Estudiantil Gratuito Provincial (BEGUP)',
                'descripcion' => 'Solicitud de beneficio de transporte interurbano provincial.',
                'requiere_pago' => false,
                'monto' => 0,
                'requiere_legajo_completo' => false,
                'requiere_plan_completo' => false,
                'activo' => true,
            ],
            [
                'codigo' => 'analitico_parcial',
                'nombre' => 'Certificado Analítico Parcial',
                'descripcion' => 'Emisión de certificado analítico con materias aprobadas a la fecha.',
                'requiere_pago' => false,
                'monto' => 0,
                'requiere_legajo_completo' => false,
                'requiere_plan_completo' => false,
                'activo' => true,
            ],
            [
                'codigo' => 'analitico_completo',
                'nombre' => 'Certificado Analítico Completo',
                'descripcion' => 'Emisión de certificado analítico final de carrera.',
                'requiere_pago' => false,
                'monto' => 0,
                'requiere_legajo_completo' => true,
                'requiere_plan_completo' => true,
                'activo' => true,
            ],
            [
                'codigo' => 'titulo_en_tramite',
                'nombre' => 'Constancia de Título en Trámite',
                'descripcion' => 'Constancia oficial para egresados con legajo y plan de estudios completos.',
                'requiere_pago' => false,
                'monto' => 0,
                'requiere_legajo_completo' => true,
                'requiere_plan_completo' => true,
                'activo' => true,
            ],
            [
                'codigo' => 'certificado_regular',
                'nombre' => 'Certificado de Alumno Regular',
                'descripcion' => 'Constancia de cursado regular para el ciclo lectivo vigente.',
                'requiere_pago' => false,
                'monto' => 0,
                'requiere_legajo_completo' => false,
                'requiere_plan_completo' => false,
                'activo' => true,
            ],
        ];

        foreach ($tipos as $tipo) {
            TipoTramite::query()->updateOrCreate(
                ['codigo' => $tipo['codigo']],
                $tipo,
            );
        }
    }
}
