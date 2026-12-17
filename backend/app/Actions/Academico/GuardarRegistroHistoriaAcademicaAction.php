<?php

namespace App\Actions\Academico;

use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\Analitico;
use App\Models\AuditLog;
use App\Models\Materia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuardarRegistroHistoriaAcademicaAction
{
    /**
     * @var list<string>
     */
    public const CONDICIONES_VALIDAS = [
        'Promocion',
        'Examen Final',
        'Equivalencia',
        'Adeuda',
    ];

    /**
     * @var list<string>
     */
    public const CONDICIONES_APROBADAS = [
        'Promocion',
        'Examen Final',
        'Equivalencia',
    ];

    public function __construct(
        private readonly RegistrarNotaAuditoriaAction $registrarNotaAuditoria,
    ) {}

    public function handle(
        Alumno $alumno,
        Materia $materia,
        string $condicionFinal,
        ?float $notaFinal = null,
        ?string $fechaNotaFinal = null,
        ?string $libro = null,
        ?string $folio = null,
        ?int $cursadaId = null,
        ?int $inscripcionMesaId = null,
        ?int $actaVolanteId = null,
        bool $sobrescribirAprobada = false,
        ?int $actorId = null,
        ?string $motivo = null,
        string $origenAuditoria = 'libro_matriz',
        ?string $ip = null,
    ): Analitico {
        if (! in_array($condicionFinal, self::CONDICIONES_VALIDAS, true)) {
            throw ValidationException::withMessages([
                'condicion_final' => ["Condición final [{$condicionFinal}] inválida."],
            ]);
        }

        if ($notaFinal !== null && ($notaFinal < 1.0 || $notaFinal > 10.0)) {
            throw ValidationException::withMessages([
                'nota_final' => ['La nota final debe estar entre 1.00 y 10.00.'],
            ]);
        }

        return DB::transaction(function () use (
            $alumno,
            $materia,
            $condicionFinal,
            $notaFinal,
            $fechaNotaFinal,
            $libro,
            $folio,
            $cursadaId,
            $inscripcionMesaId,
            $actaVolanteId,
            $sobrescribirAprobada,
            $actorId,
            $motivo,
            $origenAuditoria,
            $ip,
        ): Analitico {
            /** @var Analitico|null $existente */
            $existente = Analitico::query()
                ->where('alumno_id', $alumno->id)
                ->where('materia_id', $materia->id)
                ->lockForUpdate()
                ->first();

            if ($existente !== null && in_array($existente->condicion_final, self::CONDICIONES_APROBADAS, true)) {
                if (! $sobrescribirAprobada) {
                    return $existente;
                }

                if (trim((string) $motivo) === '') {
                    throw ValidationException::withMessages([
                        'motivo' => ['Debe indicar un motivo para rectificar una materia ya aprobada en Libro Matriz.'],
                    ]);
                }
            }

            $materia->loadMissing('modulo');

            $planEstudioId = AlumnoCarrera::query()
                ->where('alumno_id', $alumno->id)
                ->where('carrera_id', $materia->carrera_id)
                ->value('plan_estudio_id')
                ?? $materia->modulo?->plan_estudio_id;

            $datosAntes = $existente?->only([
                'condicion_final',
                'nota_final',
                'fecha_nota_final',
                'libro',
                'folio',
            ]);

            $payload = [
                'carrera_id' => $materia->carrera_id,
                'plan_estudio_id' => $planEstudioId,
                'cursada_id' => $cursadaId ?? $existente?->cursada_id,
                'inscripcion_mesa_id' => $inscripcionMesaId ?? $existente?->inscripcion_mesa_id,
                'acta_volante_id' => $actaVolanteId ?? $existente?->acta_volante_id,
                'condicion_final' => $condicionFinal,
                'nota_final' => $notaFinal,
                'fecha_nota_final' => $fechaNotaFinal,
                'libro' => $libro,
                'folio' => $folio,
            ];

            if ($existente === null) {
                $registro = Analitico::query()->create([
                    'alumno_id' => $alumno->id,
                    'materia_id' => $materia->id,
                    ...$payload,
                ]);
            } else {
                $existente->update($payload);
                $registro = $existente;
            }

            $this->registrarNotaAuditoria->handle(
                alumnoId: $alumno->id,
                materiaId: $materia->id,
                origen: $origenAuditoria,
                referenciaId: $registro->id,
                condicionAnterior: $datosAntes['condicion_final'] ?? null,
                notaAnterior: isset($datosAntes['nota_final']) ? (float) $datosAntes['nota_final'] : null,
                condicionNueva: $registro->condicion_final,
                notaNueva: $registro->nota_final !== null ? (float) $registro->nota_final : null,
                libro: $registro->libro,
                folio: $registro->folio,
                actorId: $actorId,
                motivo: $motivo,
                ip: $ip,
            );

            if ($sobrescribirAprobada && $existente !== null) {
                AuditLog::query()->create([
                    'actor_id' => $actorId,
                    'accion' => 'rectificacion_libro_matriz',
                    'entidad_tipo' => Analitico::class,
                    'entidad_id' => $registro->id,
                    'datos_antes' => $datosAntes,
                    'datos_despues' => $registro->only(['condicion_final', 'nota_final', 'fecha_nota_final', 'libro', 'folio']),
                    'motivo' => $motivo,
                    'ip' => $ip,
                    'created_at' => now(),
                ]);
            }

            return $registro;
        });
    }
}
