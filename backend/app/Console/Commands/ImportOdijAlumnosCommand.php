<?php

namespace App\Console\Commands;

use App\Services\External\OdijAlumnoImportService;
use Illuminate\Console\Command;

class ImportOdijAlumnosCommand extends Command
{
    protected $signature = 'sga:import-odij
        {--dni= : Filtrar por DNI puntual}
        {--carrera= : Filtrar por nombre de carrera}
        {--periodo-desde= : Período inicial (ej. 2025)}
        {--periodo-hasta= : Período final (ej. 2027)}
        {--turno= : Filtrar por turno (Mañana, Tarde, Noche)}
        {--sync-carreras : Sincronizar catálogo de carreras desde /carreras antes de importar alumnos}
        {--dry-run : Simula la importación sin guardar cambios en la base de datos}';

    protected $description = 'Importa alumnos e inscripciones desde la API externa de ODIJ (1°, 2° y 3° año) de forma no destructiva.';

    public function handle(OdijAlumnoImportService $importService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $filtros = [
            'dni' => $this->option('dni'),
            'carrera' => $this->option('carrera'),
            'periodo_desde' => $this->option('periodo-desde'),
            'periodo_hasta' => $this->option('periodo-hasta'),
            'turno' => $this->option('turno'),
            'sync_carreras' => (bool) $this->option('sync-carreras'),
        ];

        $this->info($dryRun ? 'Iniciando simulación (--dry-run) contra API ODIJ...' : 'Iniciando importación desde API ODIJ...');

        $resultado = $importService->importar($filtros, $dryRun);

        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Páginas procesadas', (string) $resultado['paginas_procesadas']],
                ['Alumnos leídos', (string) $resultado['total_alumnos_leidos']],
                ['Creados', (string) $resultado['creados']],
                ['Actualizados', (string) $resultado['actualizados']],
                ['Omitidos', (string) $resultado['omitidos']],
                ['Usuarios creados', (string) $resultado['users_creados']],
                ['Inscripciones procesadas', (string) $resultado['inscripciones_procesadas']],
                ['Inscripciones omitidas', (string) $resultado['inscripciones_omitidas']],
                ['Cursos creados', (string) $resultado['cursos_creados']],
                ['Carreras sincronizadas', (string) $resultado['carreras_sincronizadas']],
            ],
        );

        foreach ($resultado['advertencias'] as $advertencia) {
            $this->warn($advertencia);
        }

        return self::SUCCESS;
    }
}
