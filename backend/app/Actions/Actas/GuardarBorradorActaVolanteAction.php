<?php

namespace App\Actions\Actas;

use App\Contracts\Actas\ActaVolanteInscriptosProvider;
use App\Enums\ActaVolanteEstado;
use App\Enums\ActaVolanteEstadoNomina;
use App\Enums\LlamadoExamen;
use App\Models\ActaVolante;
use App\Models\ActaVolanteEvento;
use App\Models\ActaVolanteInscripto;
use App\Models\ActaVolanteInscriptoFuente;
use App\Models\MesaExamen;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuardarBorradorActaVolanteAction
{
    public function __construct(
        private readonly ActaVolanteInscriptosProvider $provider,
        private readonly ActaVolanteSelectionHasher $hasher,
    ) {}

    public function guardarParaMesa(
        MesaExamen $mesa,
        User $actor,
        ?string $condicion = null,
        ?string $libro = null,
        ?string $folio = null,
        ?int $reemplazaActaId = null,
    ): ActaVolante {
        $mesa->loadMissing(['materia.carrera', 'convocatoria']);
        $condicionKey = $condicion ?: 'todas';
        $selectionHash = $this->hasher->selectionHash($mesa, $condicionKey);
        $activeDraftKey = $this->hasher->activeDraftKey($selectionHash);
        $nominaResuelta = $this->provider->resolveForMesa($mesa, $condicion);

        return DB::transaction(function () use (
            $mesa,
            $actor,
            $condicionKey,
            $libro,
            $folio,
            $reemplazaActaId,
            $selectionHash,
            $activeDraftKey,
            $nominaResuelta,
        ): ActaVolante {
            /** @var ActaVolante|null $acta */
            $acta = ActaVolante::query()
                ->where('active_draft_key', $activeDraftKey)
                ->with('inscriptos')
                ->lockForUpdate()
                ->first();

            $llamadoLabel = $mesa->llamado instanceof LlamadoExamen
                ? $mesa->llamado->label()
                : LlamadoExamen::from((string) $mesa->llamado)->label();

            if ($acta === null) {
                $ultimaVersion = (int) ActaVolante::query()
                    ->where('selection_hash', $selectionHash)
                    ->max('version');

                $acta = ActaVolante::query()->create([
                    'selection_hash' => $selectionHash,
                    'active_draft_key' => $activeDraftKey,
                    'version' => $ultimaVersion + 1,
                    'reemplaza_acta_volante_id' => $reemplazaActaId,
                    'mesa_examen_id' => $mesa->id,
                    'convocatoria_id' => $mesa->convocatoria_id,
                    'carrera_id' => $mesa->materia->carrera_id,
                    'materia_id' => $mesa->materia_id,
                    'carrera_nombre' => $mesa->materia->carrera->nombre,
                    'materia_nombre' => $mesa->materia->nombre,
                    'materia_anio' => $mesa->materia->anio,
                    'turno' => $mesa->turno,
                    'condicion' => $condicionKey,
                    'llamado' => $llamadoLabel,
                    'fecha_examen' => $mesa->fecha->toDateString(),
                    'ciclo_lectivo' => $mesa->ciclo_lectivo,
                    'libro' => $libro,
                    'folio' => $folio,
                    'estado' => ActaVolanteEstado::Borrador,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
            } else {
                $acta->update([
                    'libro' => $libro ?? $acta->libro,
                    'folio' => $folio ?? $acta->folio,
                    'updated_by' => $actor->id,
                ]);
            }

            $existentes = $acta->inscriptos->keyBy('identity_key');
            $identityKeysVigentes = [];
            $orden = 1;

            foreach ($nominaResuelta as $row) {
                $identityKey = (string) $row['identity_key'];
                $identityKeysVigentes[] = $identityKey;

                /** @var ActaVolanteInscripto|null $existente */
                $existente = $existentes->get($identityKey);
                $preservarExcluido = $existente !== null
                    && $existente->estado_nomina === ActaVolanteEstadoNomina::Excluido;

                $inscripto = ActaVolanteInscripto::query()->updateOrCreate(
                    [
                        'acta_volante_id' => $acta->id,
                        'identity_key' => $identityKey,
                    ],
                    [
                        'alumno_id' => $row['alumno_id'],
                        'dni' => $row['dni'],
                        'apellido' => $row['apellido'],
                        'nombres' => $row['nombres'],
                        'condicion' => $row['condicion'],
                        'origen_resuelto' => $row['origen_resuelto'],
                        'estado_academico' => $row['estado_academico'],
                        'nota_snapshot' => $row['nota_snapshot'],
                        'estado_nomina' => $preservarExcluido ? ActaVolanteEstadoNomina::Excluido : ActaVolanteEstadoNomina::Incluido,
                        'orden' => $orden++,
                    ],
                );

                $inscripto->fuentes()->delete();

                foreach ($row['fuentes'] as $fuente) {
                    ActaVolanteInscriptoFuente::query()->create([
                        'acta_volante_inscripto_id' => $inscripto->id,
                        'sistema' => $fuente['sistema'],
                        'source_key' => $fuente['source_key'],
                        'inscripcion_mesa_id' => $fuente['inscripcion_mesa_id'],
                        'ficha_permiso_examen_id' => $fuente['ficha_permiso_examen_id'],
                        'external_reference' => $fuente['external_reference'],
                        'snapshot' => $fuente['snapshot'],
                    ]);
                }
            }

            if ($identityKeysVigentes === []) {
                $acta->inscriptos()->delete();
            } else {
                $acta->inscriptos()
                    ->whereNotIn('identity_key', $identityKeysVigentes)
                    ->delete();
            }

            $this->recalcularContadores($acta);

            ActaVolanteEvento::query()->create([
                'acta_volante_id' => $acta->id,
                'evento' => 'borrador',
                'actor_id' => $actor->id,
                'actor_nombre' => $actor->name,
                'metadata' => [
                    'cantidad_total' => $acta->cantidad_total,
                    'cantidad_incluidos' => $acta->cantidad_incluidos,
                ],
                'created_at' => now(),
            ]);

            return $acta->fresh(['inscriptos.fuentes']);
        });
    }

    public function excluirInscripto(ActaVolanteInscripto $inscripto, User $actor, string $motivo): ActaVolante
    {
        if (trim($motivo) === '') {
            throw ValidationException::withMessages([
                'motivo' => ['El motivo de exclusión de nómina es obligatorio.'],
            ]);
        }

        return DB::transaction(function () use ($inscripto, $actor, $motivo): ActaVolante {
            /** @var ActaVolante $acta */
            $acta = ActaVolante::query()
                ->whereKey($inscripto->acta_volante_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($acta->estado !== ActaVolanteEstado::Borrador) {
                throw ValidationException::withMessages([
                    'acta' => ['Solo se pueden modificar exclusiones en actas en estado borrador.'],
                ]);
            }

            $inscripto->update([
                'estado_nomina' => ActaVolanteEstadoNomina::Excluido,
                'motivo_exclusion' => $motivo,
                'excluido_by' => $actor->id,
                'excluido_at' => now(),
            ]);

            $this->recalcularContadores($acta);

            ActaVolanteEvento::query()->create([
                'acta_volante_id' => $acta->id,
                'evento' => 'inscripto_excluido',
                'actor_id' => $actor->id,
                'actor_nombre' => $actor->name,
                'metadata' => [
                    'inscripto_id' => $inscripto->id,
                    'motivo' => $motivo,
                ],
                'created_at' => now(),
            ]);

            return $acta->fresh('inscriptos');
        });
    }

    public function incluirInscripto(ActaVolanteInscripto $inscripto, User $actor): ActaVolante
    {
        return DB::transaction(function () use ($inscripto): ActaVolante {
            /** @var ActaVolante $acta */
            $acta = ActaVolante::query()
                ->whereKey($inscripto->acta_volante_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($acta->estado !== ActaVolanteEstado::Borrador) {
                throw ValidationException::withMessages([
                    'acta' => ['Solo se pueden reincorporar inscriptos en actas en estado borrador.'],
                ]);
            }

            $inscripto->update([
                'estado_nomina' => ActaVolanteEstadoNomina::Incluido,
                'motivo_exclusion' => null,
                'excluido_by' => null,
                'excluido_at' => null,
            ]);

            $this->recalcularContadores($acta);

            return $acta->fresh('inscriptos');
        });
    }

    private function recalcularContadores(ActaVolante $acta): void
    {
        $todos = $acta->inscriptos()->get();
        $incluidos = $todos->where('estado_nomina', ActaVolanteEstadoNomina::Incluido)->count();
        $excluidos = $todos->where('estado_nomina', ActaVolanteEstadoNomina::Excluido)->count();

        $acta->update([
            'cantidad_total' => $todos->count(),
            'cantidad_incluidos' => $incluidos,
            'cantidad_excluidos' => $excluidos,
        ]);
    }
}
