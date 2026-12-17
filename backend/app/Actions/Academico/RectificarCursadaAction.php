<?php

namespace App\Actions\Academico;

use App\Enums\RegimenAprobacion;
use App\Models\AuditLog;
use App\Models\Cursada;
use App\Models\User;
use App\Support\ValidadorCalificacionCursada;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RectificarCursadaAction
{
    public function __construct(
        private readonly RegistrarNotaAuditoriaAction $registrarNotaAuditoria,
        private readonly GuardarRegistroHistoriaAcademicaAction $guardarHistoriaAcademica,
    ) {}

    public function handle(
        Cursada $cursada,
        string $nuevoEstado,
        ?float $nuevaNota,
        User $actor,
        string $motivo,
        ?string $fechaNota = null,
        ?string $ip = null,
    ): Cursada {
        if (trim($motivo) === '') {
            throw ValidationException::withMessages([
                'motivo' => ['El motivo de rectificación es obligatorio.'],
            ]);
        }

        $cursada->loadMissing(['alumno', 'clase.materia']);
        $regimen = $cursada->clase->materia->regimen_aprobacion instanceof RegimenAprobacion
            ? $cursada->clase->materia->regimen_aprobacion
            : RegimenAprobacion::from((string) $cursada->clase->materia->regimen_aprobacion);

        ValidadorCalificacionCursada::validar(
            regimen: $regimen,
            estado: $nuevoEstado,
            nota: $nuevaNota,
            permitirEquivalencia: true,
        );

        return DB::transaction(function () use ($cursada, $nuevoEstado, $nuevaNota, $actor, $motivo, $fechaNota, $ip): Cursada {
            /** @var Cursada $locked */
            $locked = Cursada::query()
                ->with(['alumno', 'clase.materia'])
                ->whereKey($cursada->id)
                ->lockForUpdate()
                ->firstOrFail();

            $antes = $locked->only(['estado', 'nota_final', 'fecha_nota_final', 'vencimiento_regularidad']);
            $fecha = $fechaNota ?: now()->toDateString();

            $vencimiento = $nuevoEstado === 'regularizado'
                ? ValidadorCalificacionCursada::calcularVencimientoRegularidad()
                : null;

            $locked->update([
                'estado' => $nuevoEstado,
                'nota_final' => $nuevaNota,
                'fecha_nota_final' => in_array($nuevoEstado, ['cursando', 'ausente'], true) ? null : $fecha,
                'vencimiento_regularidad' => $vencimiento,
                'motivo_cierre' => $motivo,
                'cerrada_por_id' => $locked->cerrada_por_id ?? $actor->id,
                'cerrada_at' => $locked->cerrada_at ?? now(),
            ]);

            $this->registrarNotaAuditoria->handle(
                alumnoId: $locked->alumno_id,
                materiaId: $locked->clase->materia_id,
                origen: 'rectificacion_cursada',
                referenciaId: $locked->id,
                condicionAnterior: $antes['estado'],
                notaAnterior: $antes['nota_final'] !== null ? (float) $antes['nota_final'] : null,
                condicionNueva: $locked->estado,
                notaNueva: $locked->nota_final !== null ? (float) $locked->nota_final : null,
                actorId: $actor->id,
                motivo: $motivo,
                ip: $ip,
            );

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'accion' => 'rectificacion_cursada',
                'entidad_tipo' => Cursada::class,
                'entidad_id' => $locked->id,
                'datos_antes' => $antes,
                'datos_despues' => $locked->only(['estado', 'nota_final', 'fecha_nota_final', 'vencimiento_regularidad']),
                'motivo' => $motivo,
                'ip' => $ip,
                'created_at' => now(),
            ]);

            if (in_array($nuevoEstado, ['promocionado', 'equivalencia'], true)) {
                $this->guardarHistoriaAcademica->handle(
                    alumno: $locked->alumno,
                    materia: $locked->clase->materia,
                    condicionFinal: $nuevoEstado === 'promocionado' ? 'Promocion' : 'Equivalencia',
                    notaFinal: $nuevaNota,
                    fechaNotaFinal: $fecha,
                    cursadaId: $locked->id,
                    sobrescribirAprobada: false,
                    actorId: $actor->id,
                    motivo: $motivo,
                    origenAuditoria: 'consolidacion_rectificacion',
                    ip: $ip,
                );
            }

            return $locked->fresh(['alumno', 'clase.materia']);
        });
    }
}
