<?php

namespace App\Actions\Actas;

use App\Enums\ActaVolanteEstado;
use App\Models\ActaVolante;
use App\Models\ActaVolanteEvento;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AnularActaVolanteAction
{
    public function handle(ActaVolante $actaVolante, User $actor, string $motivo): ActaVolante
    {
        if (trim($motivo) === '') {
            throw ValidationException::withMessages([
                'motivo' => ['Debe especificar un motivo para anular el acta volante.'],
            ]);
        }

        return DB::transaction(function () use ($actaVolante, $actor, $motivo): ActaVolante {
            /** @var ActaVolante $acta */
            $acta = ActaVolante::query()
                ->whereKey($actaVolante->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($acta->estado, [ActaVolanteEstado::Anulada, ActaVolanteEstado::Cerrada], true)) {
                throw ValidationException::withMessages([
                    'acta' => ['No se puede anular un acta que ya se encuentra cerrada o anulada.'],
                ]);
            }

            $acta->update([
                'active_draft_key' => null,
                'estado' => ActaVolanteEstado::Anulada,
                'anulada_at' => now(),
                'anulada_by' => $actor->id,
                'motivo_anulacion' => $motivo,
                'updated_by' => $actor->id,
            ]);

            ActaVolanteEvento::query()->create([
                'acta_volante_id' => $acta->id,
                'evento' => 'anulada',
                'actor_id' => $actor->id,
                'actor_nombre' => $actor->name,
                'metadata' => ['motivo' => $motivo],
                'created_at' => now(),
            ]);

            return $acta->fresh('eventos');
        });
    }
}
