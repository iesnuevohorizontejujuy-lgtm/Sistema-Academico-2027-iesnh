<?php

namespace App\Actions\Academico;

use App\Models\Alumno;
use App\Models\Materia;
use App\Models\User;
use App\Support\AsocodijNombreNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ImportarHistoriaAcademicaAction
{
    public function __construct(
        private readonly GuardarRegistroHistoriaAcademicaAction $guardarHistoriaAcademica,
    ) {}

    /**
     * @return array{procesadas: int, omitidas: int, errores: list<string>}
     */
    public function importarArchivo(
        int $planEstudioId,
        UploadedFile|string $archivo,
        User $actor,
        bool $sobrescribirAprobadas = false,
        ?string $motivo = null,
        ?string $ip = null,
    ): array {
        $importer = new class implements ToCollection, WithHeadingRow
        {
            /** @var Collection<int, Collection<string, mixed>> */
            public Collection $rows;

            public function __construct()
            {
                $this->rows = collect();
            }

            public function collection(Collection $collection): void
            {
                $this->rows = $collection;
            }
        };

        Excel::import($importer, $archivo);

        $filas = $importer->rows
            ->map(static fn (Collection $row): array => $row->all())
            ->values()
            ->all();

        return $this->importarFilas(
            planEstudioId: $planEstudioId,
            filas: $filas,
            actor: $actor,
            sobrescribirAprobadas: $sobrescribirAprobadas,
            motivo: $motivo,
            ip: $ip,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return array{procesadas: int, omitidas: int, errores: list<string>}
     */
    public function importarFilas(
        int $planEstudioId,
        array $filas,
        User $actor,
        bool $sobrescribirAprobadas = false,
        ?string $motivo = null,
        ?string $ip = null,
    ): array {
        $materiasPlan = Materia::query()
            ->whereHas('modulo', fn ($query) => $query->where('plan_estudio_id', $planEstudioId))
            ->get();

        $materiasPorCodigo = $materiasPlan
            ->filter(static fn (Materia $m): bool => filled($m->codigo))
            ->keyBy(static fn (Materia $m): string => mb_strtolower(trim((string) $m->codigo), 'UTF-8'));

        $materiasPorNombre = $materiasPlan
            ->keyBy(static fn (Materia $m): string => AsocodijNombreNormalizer::carrera($m->nombre));

        $dnis = collect($filas)
            ->map(static fn (array $fila): string => AsocodijNombreNormalizer::dni(isset($fila['dni']) ? (string) $fila['dni'] : null))
            ->filter(static fn (string $dni): bool => $dni !== '')
            ->unique()
            ->values();

        $alumnosPorDni = Alumno::query()
            ->whereIn('dni', $dnis)
            ->get()
            ->keyBy('dni');

        $procesadas = 0;
        $omitidas = 0;
        $errores = [];

        foreach ($filas as $index => $fila) {
            $linea = $index + 2;
            $dni = AsocodijNombreNormalizer::dni(isset($fila['dni']) ? (string) $fila['dni'] : null);

            if ($dni === '') {
                $omitidas++;

                continue;
            }

            /** @var Alumno|null $alumno */
            $alumno = $alumnosPorDni->get($dni);

            if ($alumno === null) {
                $omitidas++;
                $errores[] = "Fila {$linea}: alumno con DNI {$dni} no encontrado.";

                continue;
            }

            $codigo = mb_strtolower(trim((string) ($fila['materia_codigo'] ?? '')), 'UTF-8');
            $nombreNorm = AsocodijNombreNormalizer::carrera((string) ($fila['materia_nombre'] ?? ''));

            /** @var Materia|null $materia */
            $materia = $codigo !== '' ? $materiasPorCodigo->get($codigo) : null;
            $materia ??= $nombreNorm !== '' ? $materiasPorNombre->get($nombreNorm) : null;

            if ($materia === null) {
                $omitidas++;
                $errores[] = "Fila {$linea}: materia no encontrada en el plan seleccionado.";

                continue;
            }

            $condicion = trim((string) ($fila['condicion_final'] ?? ''));
            $nota = isset($fila['nota_final']) && $fila['nota_final'] !== '' ? (float) $fila['nota_final'] : null;
            $fecha = isset($fila['fecha_nota_final']) && trim((string) $fila['fecha_nota_final']) !== ''
                ? trim((string) $fila['fecha_nota_final'])
                : null;
            $libro = isset($fila['libro']) && trim((string) $fila['libro']) !== '' ? trim((string) $fila['libro']) : null;
            $folio = isset($fila['folio']) && trim((string) $fila['folio']) !== '' ? trim((string) $fila['folio']) : null;

            try {
                $this->guardarHistoriaAcademica->handle(
                    alumno: $alumno,
                    materia: $materia,
                    condicionFinal: $condicion,
                    notaFinal: $nota,
                    fechaNotaFinal: $fecha,
                    libro: $libro,
                    folio: $folio,
                    sobrescribirAprobada: $sobrescribirAprobadas,
                    actorId: $actor->id,
                    motivo: $motivo ?: 'Importación masiva Libro Matriz',
                    origenAuditoria: 'importacion_excel',
                    ip: $ip,
                );
                $procesadas++;
            } catch (Throwable $exception) {
                $omitidas++;
                $errores[] = "Fila {$linea}: {$exception->getMessage()}";
            }
        }

        return [
            'procesadas' => $procesadas,
            'omitidas' => $omitidas,
            'errores' => $errores,
        ];
    }
}
