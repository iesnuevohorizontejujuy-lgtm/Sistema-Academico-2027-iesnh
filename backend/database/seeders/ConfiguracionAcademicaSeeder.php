<?php

namespace Database\Seeders;

use App\Models\ConfiguracionAcademica;
use Illuminate\Database\Seeder;

class ConfiguracionAcademicaSeeder extends Seeder
{
    public function run(): void
    {
        $parametros = [
            [
                'clave' => 'anios_vigencia_regularidad',
                'valor' => ['value' => null],
                'descripcion' => 'Cantidad de años de vigencia de la regularidad al cerrar cursada (null = sin vencimiento).',
            ],
            [
                'clave' => 'bloquear_choque_horario_materias',
                'valor' => ['value' => false],
                'descripcion' => 'Si es true, el carrito de materias bloquea la inscripción ante superposición horaria.',
            ],
        ];

        foreach ($parametros as $parametro) {
            ConfiguracionAcademica::query()->firstOrCreate(
                ['clave' => $parametro['clave']],
                [
                    'valor' => $parametro['valor'],
                    'descripcion' => $parametro['descripcion'],
                ],
            );
        }
    }
}
