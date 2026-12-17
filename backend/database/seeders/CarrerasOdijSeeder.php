<?php

namespace Database\Seeders;

use App\Models\Carrera;
use App\Models\Modulo;
use App\Models\PlanEstudio;
use Illuminate\Database\Seeder;

class CarrerasOdijSeeder extends Seeder
{
    /**
     * @var array<int, string>
     */
    private const CARRERAS_ODIJ = [
        24 => 'ENFERMERÍA',
        98 => 'TEC. SUP. EN ACOMPAÑAMIENTO TERAPÉUTICO',
        87 => 'TEC. SUP. EN ADMINISTRACIÓN FINANCIERA',
        88 => 'TEC. SUP. EN ADMINISTRACIÓN Y GESTIÓN DE SERVICIOS DE SALUD',
        59 => 'TEC. SUP. EN AGENTE SANITARIO Y PROMOTOR DE LA SALUD',
        133 => 'TEC. SUP. EN CIENCIA DE DATOS E INTELIGENCIA ARTIFICIAL',
        47 => 'TEC. SUP. EN COCINA REGIONAL Y CULTURA ALIMENTARIA',
        23 => 'TEC. SUP. EN DESARROLLO DE SOFTWARE',
        100 => 'TEC. SUP. EN ESTERILIZACIÓN',
        43 => 'TEC. SUP. EN FARMACIA',
        92 => 'TEC. SUP. EN GESTIÓN JURÍDICA',
        93 => 'TEC. SUP. EN HEMOTERAPIA',
        20 => 'TEC. SUP. EN HIGIENE Y SEGURIDAD LABORAL',
        44 => 'TEC. SUP. EN LABORATORIO DE ANÁLISIS CLÍNICOS',
        94 => 'TEC. SUP. EN NIÑEZ Y ADOLESCENCIA',
        62 => 'TEC. SUP. EN PERIODISMO Y NUEVAS TECNOLOGÍAS',
        95 => 'TEC. SUP. EN PREPARACIÓN FÍSICA',
        48 => 'TEC. SUP. EN PRÓTESIS DENTAL',
        51 => 'TEC. SUP. EN TRADUCCIÓN TÉCNICO-CIENTÍFICA EN INGLES',
    ];

    public function run(): void
    {
        foreach (self::CARRERAS_ODIJ as $odijId => $nombre) {
            $nombreLimpio = trim($nombre);

            $carrera = Carrera::withTrashed()->updateOrCreate(
                ['odij_id' => $odijId],
                [
                    'nombre' => $nombreLimpio,
                    'activa' => true,
                    'deleted_at' => null,
                ],
            );

            $plan = PlanEstudio::query()->firstOrCreate(
                [
                    'carrera_id' => $carrera->id,
                    'nombre' => 'Plan Vigente',
                ],
                [
                    'cohorte_desde' => 2024,
                    'cohorte_hasta' => null,
                    'activo' => true,
                ],
            );

            foreach ([1 => '1° Año', 2 => '2° Año', 3 => '3° Año'] as $orden => $nombreModulo) {
                Modulo::query()->firstOrCreate(
                    [
                        'plan_estudio_id' => $plan->id,
                        'orden' => $orden,
                    ],
                    [
                        'nombre' => $nombreModulo,
                    ],
                );
            }
        }
    }
}
