<?php

namespace App\Console\Commands;

use App\Services\External\OdijAlumnoImportService;
use Illuminate\Console\Command;
use Symfony\Component\Console\Helper\ProgressBar;

class ImportOdijAlumnosCommand extends Command
{
    protected $signature = 'sga:import-odij
        {--dni= : Filtrar por DNI puntual}
        {--nombre= : Filtrar por nombre en la API ODIJ}
        {--search= : Búsqueda general en la API ODIJ}
        {--inscripcion-fecha= : Fecha de inscripción a consultar en ODIJ (AAAA-MM-DD)}
        {--carrera= : Filtrar por nombre de carrera}
        {--periodo-desde= : Período inicial (ej. 2025)}
        {--periodo-hasta= : Período final (ej. 2027)}
        {--turno= : Filtrar por turno (Mañana, Tarde, Noche)}
        {--sync-carreras : Sincronizar catálogo de carreras desde /carreras antes de importar alumnos}
        {--dry-run : Simula la importación sin guardar cambios en la base de datos}';

    protected $description = 'Importa alumnos e inscripciones desde la API externa de ODIJ (1°, 2° y 3° año) de forma no destructiva.';

    public function handle(OdijAlumnoImportService $importService): int
    {
        $inicio = hrtime(true);
        $dryRun = (bool) $this->option('dry-run');
        $fechaInscripcion = $this->option('inscripcion-fecha');

        if ($fechaInscripcion !== null && ! \Illuminate\Support\Facades\Validator::make(
            ['fecha' => $fechaInscripcion],
            ['fecha' => ['required', 'date_format:Y-m-d']],
        )->passes()) {
            $this->error('La fecha de inscripción debe tener el formato AAAA-MM-DD y ser válida.');

            return self::FAILURE;
        }

        $filtros = [
            'dni' => $this->option('dni'),
            'nombre' => $this->option('nombre'),
            'search' => $this->option('search'),
            'inscripcion_fecha' => $fechaInscripcion,
            'carrera' => $this->option('carrera'),
            'periodo_desde' => $this->option('periodo-desde'),
            'periodo_hasta' => $this->option('periodo-hasta'),
            'turno' => $this->option('turno'),
            'sync_carreras' => (bool) $this->option('sync-carreras'),
        ];

        $this->info($dryRun ? 'Iniciando simulación (--dry-run) contra API ODIJ...' : 'Iniciando importación desde API ODIJ...');

        $barra = null;
        $resultado = $importService->importar(
            filtros: $filtros,
            dryRun: $dryRun,
            progreso: function (int $procesadas, int $total) use (&$barra): void {
                if ($barra === null) {
                    $barra = new ProgressBar($this->output, $total);
                    $barra->setFormat(' %current%/%max% páginas [%bar%] %percent:3s%%');
                    $barra->start();
                }

                $barra->setMaxSteps($total);
                $barra->setProgress($procesadas);
            },
        );

        if ($barra !== null) {
            $barra->finish();
            $this->newLine(2);
        }

        $segundos = (int) floor((hrtime(true) - $inicio) / 1_000_000_000);

        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Páginas procesadas', (string) $resultado['paginas_procesadas']],
                ['Alumnos leídos', (string) $resultado['total_alumnos_leidos']],
                ['Alumnos encontrados 2024', (string) $resultado['alumnos_por_periodo'][2024]],
                ['Alumnos encontrados 2025', (string) $resultado['alumnos_por_periodo'][2025]],
                ['Alumnos encontrados 2026', (string) $resultado['alumnos_por_periodo'][2026]],
                ['Tiempo transcurrido', sprintf('%d min %02d s', intdiv($segundos, 60), $segundos % 60)],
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
