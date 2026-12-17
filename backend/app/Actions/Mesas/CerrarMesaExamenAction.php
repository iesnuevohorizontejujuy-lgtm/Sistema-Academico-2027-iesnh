<?php

namespace App\Actions\Mesas;

use App\Actions\Academico\GuardarRegistroHistoriaAcademicaAction;
use App\Actions\Academico\RegistrarNotaAuditoriaAction;
use App\Enums\ActaVolanteEstado;
use App\Models\ActaVolante;
use App\Models\ActaVolanteEvento;
use App\Models\InscripcionMesa;
use App\Models\MesaExamen;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CerrarMesaExamenAction
{
    public function __construct(
        private readonly RegistrarNotaAuditoriaAction $registrarNotaAuditoria,
        private readonly GuardarRegistroHistoriaAcademicaAction $guardarHistoriaAcademica,
    ) {}

    /**
     * @return array{mesa_id: int, aprobados_consolidados: int, ausentes_marcados: int, actas_cerradas: int}
     */
    public function handle(MesaExamen $mesaExamen, User $actor, ?string $ip = null): array
    {
        return DB::transaction(function () use ($mesaExamen, $actor, $ip): array {
            /** @var MesaExamen $mesa */
            $mesa = MesaExamen::query()
                ->whereKey($mesaExamen->id)
                ->with('materia')
                ->lockForUpdate()
                ->firstOrFail();

            if ($mesa->estado === 'cerrada') {
                throw ValidationException::withMessages([
                    'mesa' => ['La mesa de examen ya se encuentra cerrada.'],
                ]);
            }

            $inscripciones = InscripcionMesa::query()
                ->where('mesa_examen_id', $mesa->id)
                ->with('alumno')
                ->lockForUpdate()
                ->get();

            $actasEmitidas = ActaVolante::query()
                ->where('mesa_examen_id', $mesa->id)
                ->where('estado', ActaVolanteEstado::Emitida)
                ->with('inscriptos')
                ->lockForUpdate()
                ->get();

            $actaPrincipalId = $actasEmitidas->first()?->id;
            $ausentesMarcados = 0;
            $aprobadosConsolidados = 0;

            foreach ($inscripciones as $inscripcion) {
                if ($inscripcion->estado === 'inscripto') {
                    $inscripcion->update([
                        'estado' => 'ausente',
                        'nota' => null,
                    ]);

                    $this->registrarNotaAuditoria->handle(
                        alumnoId: $inscripcion->alumno_id,
                        materiaId: $mesa->materia_id,
                        origen: 'cierre_mesa_ausente',
                        referenciaId: $inscripcion->id,
                        condicionAnterior: 'inscripto',
                        notaAnterior: null,
                        condicionNueva: 'ausente',
                        notaNueva: null,
                        libro: $inscripcion->libro,
                        folio: $inscripcion->folio,
                        actorId: $actor->id,
                        motivo: 'Pase automático a ausente al cerrar mesa de examen',
                        ip: $ip,
                    );

                    $ausentesMarcados++;
                }

                if ($inscripcion->estado === 'aprobado') {
                    $this->guardarHistoriaAcademica->handle(
                        alumno: $inscripcion->alumno,
                        materia: $mesa->materia,
                        condicionFinal: 'Examen Final',
                        notaFinal: $inscripcion->nota !== null ? (float) $inscripcion->nota : null,
                        fechaNotaFinal: $mesa->fecha->toDateString(),
                        libro: $inscripcion->libro,
                        folio: $inscripcion->folio,
                        cursadaId: $inscripcion->cursada_id,
                        inscripcionMesaId: $inscripcion->id,
                        actaVolanteId: $actaPrincipalId,
                        sobrescribirAprobada: false,
                        actorId: $actor->id,
                        motivo: 'Consolidación por aprobación en mesa de examen',
                        origenAuditoria: 'cierre_mesa_examen',
                        ip: $ip,
                    );

                    $aprobadosConsolidados++;
                }
            }

            $mesa->update(['estado' => 'cerrada']);

            $inscripcionesPorAlumno = $inscripciones->keyBy('alumno_id');
            $actasCerradas = 0;

            foreach ($actasEmitidas as $acta) {
                foreach ($acta->inscriptos as $inscriptoActa) {
                    if ($inscriptoActa->alumno_id === null) {
                        continue;
                    }

                    /** @var InscripcionMesa|null $inscripcionAlumno */
                    $inscripcionAlumno = $inscripcionesPorAlumno->get($inscriptoActa->alumno_id);

                    if ($inscripcionAlumno !== null) {
                        $inscriptoActa->update([
                            'estado_academico' => $inscripcionAlumno->estado,
                            'nota_snapshot' => $inscripcionAlumno->nota,
                        ]);
                    }
                }

                $acta->update([
                    'estado' => ActaVolanteEstado::Cerrada,
                    'cerrada_at' => now(),
                    'cerrada_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                ActaVolanteEvento::query()->create([
                    'acta_volante_id' => $acta->id,
                    'evento' => 'acta_cerrada_por_mesa',
                    'actor_id' => $actor->id,
                    'actor_nombre' => $actor->name,
                    'metadata' => [
                        'mesa_examen_id' => $mesa->id,
                        'aprobados_consolidados' => $aprobadosConsolidados,
                        'ausentes_marcados' => $ausentesMarcados,
                    ],
                    'created_at' => now(),
                ]);

                $actasCerradas++;
            }

            return [
                'mesa_id' => $mesa->id,
                'aprobados_consolidados' => $aprobadosConsolidados,
                'ausentes_marcados' => $ausentesMarcados,
                'actas_cerradas' => $actasCerradas,
            ];
        });
    }
}
