<?php

namespace App\Actions\Actas;

use App\Models\ActaVolante;
use App\Models\ActaVolanteInscripto;
use App\Models\MesaExamen;
use Illuminate\Support\Collection;

class ActaVolanteSelectionHasher
{
    public function selectionHash(MesaExamen $mesa, ?string $condicion = null): string
    {
        return hash('sha256', (string) json_encode([
            'mesa_examen_id' => $mesa->id,
            'condicion' => $condicion ?: 'todas',
        ]));
    }

    public function activeDraftKey(string $selectionHash): string
    {
        return hash('sha256', "draft:{$selectionHash}");
    }

    /**
     * @param  Collection<int, ActaVolanteInscripto>  $incluidos
     */
    public function contentHash(ActaVolante $acta, Collection $incluidos): string
    {
        $items = $incluidos
            ->map(static fn (ActaVolanteInscripto $item): array => [
                'identity_key' => $item->identity_key,
                'condicion' => $item->condicion,
                'orden' => $item->orden,
            ])
            ->values()
            ->all();

        return hash('sha256', (string) json_encode([
            'selection_hash' => $acta->selection_hash,
            'version' => $acta->version,
            'fecha_examen' => $acta->fecha_examen?->toDateString(),
            'libro' => $acta->libro,
            'folio' => $acta->folio,
            'items' => $items,
        ]));
    }
}
