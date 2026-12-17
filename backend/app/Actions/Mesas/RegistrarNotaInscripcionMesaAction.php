<?php

namespace App\Actions\Mesas;

use App\Actions\Academico\RegistrarNotaAuditoriaAction;
use App\Models\InscripcionMesa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrarNotaInscripcionMesaAction
{
    /**
     * @var list<string>
     */
    public const ESTADOS_VALIDOS = [
        'inscripto',
        'aprobado',
        'aplazado',
        'ausente',
    ];

    public function __construct(
        private readonly RegistrarNotaAuditoriaAction $registrarNotaAuditoria,
    ) {}

    public function handle(
        InscripcionMesa $inscripcionMesa,
        string $estado,
        ?float $nota = null,
        ?string $libro = null,
        ?string $folio = null,
        ?string $observaciones = null,
        ?User $actor = null,
        ?string $ip = null,
    ): InscripcionMesa {
        if (! in_array($estado, self::ESTADOS_VALIDOS, true)) {
            throw ValidationException::withMessages([
                'estado' => ["Estado [{$estado}] inválido para mesa de examen."],
            ]);
        }

        if ($estado === 'aprobado' && ($nota === null || $nota < 4.0 || $nota > 10.0)) {
            throw ValidationException::withMessages([
                'nota' => ['Para aprobar una mesa de examen la nota debe estar entre 4.00 y 10.00.'],
            ]);
        }

        if ($estado === 'aplazado' && $nota !== null && ($nota < 1.0 || $nota > 3.99)) {
            throw ValidationException::withMessages([
                'nota' => ['La nota de aplazo debe ubicarse entre 1.00 y 3.99.'],
            ]);
        }

        if (in_array($estado, ['ausente', 'inscripto'], true) && $nota !== null) {
            throw ValidationException::withMessages([
                'nota' => ["Un alumno en estado [{$estado}] no puede tener nota numérica."],
            ]);
        }

        return DB::transaction(function () use ($inscripcionMesa, $estado, $nota, $libro, $folio, $observaciones, $actor, $ip): InscripcionMesa {
            /** @var InscripcionMesa $locked */
            $locked = InscripcionMesa::query()
                ->whereKey($inscripcionMesa->id)
                ->with('mesaExamen')
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->mesaExamen->estado === 'cerrada') {
                throw ValidationException::withMessages([
                    'mesa' => ['La mesa ya se encuentra cerrada y no admite cambios directos de notas.'],
                ]);
            }

            $estadoAnterior = $locked->estado;
            $notaAnterior = $locked->nota !== null ? (float) $locked->nota : null;

            $locked->update([
                'estado' => $estado,
                'nota' => $nota,
                'libro' => $libro ?? $locked->libro,
                'folio' => $folio ?? $locked->folio,
                'observaciones' => $observaciones ?? $locked->observaciones,
            ]);

            $this->registrarNotaAuditoria->handle(
                alumnoId: $locked->alumno_id,
                materiaId: $locked->mesaExamen->materia_id,
                origen: 'mesa_examen',
                referenciaId: $locked->id,
                condicionAnterior: $estadoAnterior,
                notaAnterior: $notaAnterior,
                condicionNueva: $estado,
                notaNueva: $nota,
                libro: $locked->libro,
                folio: $locked->folio,
                actorId: $actor?->id,
                motivo: $observaciones ?: 'Carga de calificación de mesa de examen',
                ip: $ip,
            );

            return $locked->fresh(['alumno', 'mesaExamen']);
        });
    }
}
