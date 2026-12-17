<?php

namespace App\Actions\Academico;

use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCarreraCambio;
use App\Models\Analitico;
use App\Models\AuditLog;
use App\Models\Carrera;
use App\Models\Cursada;
use App\Models\Materia;
use App\Models\PlanEstudio;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CambiarCarreraAlumnoAction
{
    public function __construct(
        private readonly GuardarRegistroHistoriaAcademicaAction $guardarHistoriaAcademica,
    ) {}

    /**
     * @param  list<int>  $materiasEquivalentesDestinoIds
     */
    public function handle(
        Alumno $alumno,
        Carrera $carreraOrigen,
        Carrera $carreraDestino,
        PlanEstudio $planDestino,
        string $motivo,
        User $actor,
        ?string $ip = null,
        array $materiasEquivalentesDestinoIds = [],
    ): AlumnoCarreraCambio {
        if ($planDestino->carrera_id !== $carreraDestino->id) {
            throw ValidationException::withMessages([
                'plan_destino_id' => ['El plan de estudios destino no pertenece a la carrera seleccionada.'],
            ]);
        }

        if (blank($motivo)) {
            throw ValidationException::withMessages([
                'motivo' => ['Debe indicar el motivo administrativo del cambio de carrera.'],
            ]);
        }

        return DB::transaction(function () use (
            $alumno,
            $carreraOrigen,
            $carreraDestino,
            $planDestino,
            $motivo,
            $actor,
            $ip,
            $materiasEquivalentesDestinoIds,
        ): AlumnoCarreraCambio {
            /** @var AlumnoCarrera|null $origen */
            $origen = AlumnoCarrera::query()
                ->where('alumno_id', $alumno->id)
                ->where('carrera_id', $carreraOrigen->id)
                ->lockForUpdate()
                ->first();

            if ($origen === null) {
                throw ValidationException::withMessages([
                    'carrera_origen_id' => ['El alumno no se encuentra vinculado a la carrera origen seleccionada.'],
                ]);
            }

            $planOrigenId = $origen->plan_estudio_id;

            $cursadasActivas = Cursada::query()
                ->where('alumno_id', $alumno->id)
                ->where('estado', 'cursando')
                ->whereHas('clase.curso', fn ($query) => $query->where('carrera_id', $carreraOrigen->id))
                ->with('clase.materia:id,nombre')
                ->lockForUpdate()
                ->get();

            $cursadasCerradas = [];

            foreach ($cursadasActivas as $cursada) {
                $cursada->update([
                    'estado' => 'cerrada_cambio_carrera',
                    'motivo_cierre' => $motivo,
                    'cerrada_por_id' => $actor->id,
                    'cerrada_at' => now(),
                ]);

                $cursadasCerradas[] = [
                    'cursada_id' => $cursada->id,
                    'materia_id' => $cursada->clase?->materia_id,
                    'materia_nombre' => $cursada->clase?->materia?->nombre,
                    'ciclo_lectivo' => $cursada->ciclo_lectivo,
                ];
            }

            if ($carreraOrigen->id !== $carreraDestino->id) {
                $origen->update([
                    'estado' => 'inactivo',
                ]);
            }

            AlumnoCarrera::query()->updateOrCreate(
                [
                    'alumno_id' => $alumno->id,
                    'carrera_id' => $carreraDestino->id,
                ],
                [
                    'plan_estudio_id' => $planDestino->id,
                    'cohorte' => $origen->cohorte,
                    'estado' => 'activo',
                    'origen_alta' => 'cambio_carrera',
                ],
            );

            $equivalenciasGeneradas = [];

            if ($materiasEquivalentesDestinoIds !== []) {
                $aprobadasOrigenPorNombre = Analitico::query()
                    ->where('alumno_id', $alumno->id)
                    ->where('carrera_id', $carreraOrigen->id)
                    ->aprobados()
                    ->with('materia:id,nombre')
                    ->get()
                    ->keyBy(fn (Analitico $registro): string => mb_strtolower(trim((string) $registro->materia?->nombre)));

                $materiasDestino = Materia::query()
                    ->whereIn('id', $materiasEquivalentesDestinoIds)
                    ->whereHas('modulo', fn ($query) => $query->where('plan_estudio_id', $planDestino->id))
                    ->get();

                foreach ($materiasDestino as $materiaDestino) {
                    $claveNombre = mb_strtolower(trim($materiaDestino->nombre));
                    /** @var Analitico|null $antecedente */
                    $antecedente = $aprobadasOrigenPorNombre->get($claveNombre);

                    $registro = $this->guardarHistoriaAcademica->handle(
                        alumno: $alumno,
                        materia: $materiaDestino,
                        condicionFinal: 'Equivalencia',
                        notaFinal: $antecedente?->nota_final !== null ? (float) $antecedente->nota_final : null,
                        fechaNotaFinal: now()->toDateString(),
                        sobrescribirAprobada: false,
                        actorId: $actor->id,
                        motivo: "Equivalencia automática por cambio de carrera: {$motivo}",
                        origenAuditoria: 'cambio_carrera',
                        ip: $ip,
                    );

                    $equivalenciasGeneradas[] = [
                        'analitico_id' => $registro->id,
                        'materia_destino_id' => $materiaDestino->id,
                        'materia_destino_nombre' => $materiaDestino->nombre,
                        'nota_final' => $registro->nota_final !== null ? (float) $registro->nota_final : null,
                    ];
                }
            }

            $cambio = AlumnoCarreraCambio::query()->create([
                'alumno_id' => $alumno->id,
                'carrera_origen_id' => $carreraOrigen->id,
                'plan_origen_id' => $planOrigenId,
                'carrera_destino_id' => $carreraDestino->id,
                'plan_destino_id' => $planDestino->id,
                'cursadas_cerradas' => $cursadasCerradas,
                'equivalencias_generadas' => $equivalenciasGeneradas,
                'motivo' => $motivo,
                'realizado_por_id' => $actor->id,
                'created_at' => now(),
            ]);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'accion' => 'cambio_carrera_alumno',
                'entidad_tipo' => Alumno::class,
                'entidad_id' => $alumno->id,
                'datos_antes' => [
                    'carrera_id' => $carreraOrigen->id,
                    'plan_estudio_id' => $planOrigenId,
                ],
                'datos_despues' => [
                    'carrera_id' => $carreraDestino->id,
                    'plan_estudio_id' => $planDestino->id,
                    'cursadas_cerradas' => count($cursadasCerradas),
                    'equivalencias_generadas' => count($equivalenciasGeneradas),
                ],
                'motivo' => $motivo,
                'ip' => $ip,
                'created_at' => now(),
            ]);

            return $cambio;
        });
    }
}
