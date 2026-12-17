<?php

namespace App\Console\Commands;

use App\Actions\Auth\AprovisionarCuentaSgaAction;
use App\Models\Alumno;
use App\Models\Docente;
use Illuminate\Console\Command;

class AprovisionarCuentasSgaCommand extends Command
{
    protected $signature = 'sga:aprovisionar-cuentas';

    protected $description = 'Genera y vincula cuentas de acceso al SGA para alumnos y docentes sin usuario asignado.';

    public function handle(AprovisionarCuentaSgaAction $action): int
    {
        $alumnosCount = 0;

        Alumno::query()
            ->whereNull('user_id')
            ->orderBy('id')
            ->chunkById(100, function ($alumnos) use ($action, &$alumnosCount): void {
                foreach ($alumnos as $alumno) {
                    $action->paraAlumno($alumno);
                    $alumnosCount++;
                }
            });

        $docentesCount = 0;

        Docente::query()
            ->whereNull('user_id')
            ->orderBy('id')
            ->chunkById(100, function ($docentes) use ($action, &$docentesCount): void {
                foreach ($docentes as $docente) {
                    $action->paraDocente($docente);
                    $docentesCount++;
                }
            });

        $this->info("Cuentas SGA aprovisionadas — Alumnos: {$alumnosCount}, Docentes: {$docentesCount}.");

        return self::SUCCESS;
    }
}
