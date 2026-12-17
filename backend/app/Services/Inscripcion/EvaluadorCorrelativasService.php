<?php

namespace App\Services\Inscripcion;

use App\Enums\CondicionCorrelativa;
use App\Models\Alumno;
use App\Models\Analitico;
use App\Models\Cursada;
use App\Models\Materia;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class EvaluadorCorrelativasService
{
    /**
     * @return Collection<int, int>
     */
    public function materiasAprobadasIds(Alumno $alumno): Collection
    {
        $desdeAnaliticos = Analitico::query()
            ->whereBelongsTo($alumno)
            ->aprobados()
            ->pluck('materia_id');

        $desdeCursadas = Cursada::query()
            ->whereBelongsTo($alumno)
            ->whereIn('estado', ['promocionado', 'equivalencia'])
            ->with('clase:id,materia_id')
            ->get()
            ->pluck('clase.materia_id')
            ->filter();

        return $desdeAnaliticos
            ->merge($desdeCursadas)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, int>
     */
    public function materiasRegularesVigentesIds(Alumno $alumno, ?CarbonInterface $hoy = null): Collection
    {
        $fechaCorte = ($hoy ?? now())->toDateString();

        return Cursada::query()
            ->whereBelongsTo($alumno)
            ->where('estado', 'regularizado')
            ->where(function ($query) use ($fechaCorte): void {
                $query->whereNull('vencimiento_regularidad')
                    ->orWhereDate('vencimiento_regularidad', '>=', $fechaCorte);
            })
            ->with('clase:id,materia_id')
            ->get()
            ->pluck('clase.materia_id')
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * @param  Collection<int, int>  $aprobadasIds
     * @param  Collection<int, int>  $regularesVigentesIds
     * @return Collection<int, Materia>
     */
    public function correlativasFaltantesParaCursar(
        Materia $materia,
        Collection $aprobadasIds,
        Collection $regularesVigentesIds,
    ): Collection {
        $aprobadasLookup = $aprobadasIds->flip();
        $regularesLookup = $regularesVigentesIds->flip();

        return $materia->correlativas->filter(function (Materia $correlativa) use ($aprobadasLookup, $regularesLookup): bool {
            $condicion = (string) ($correlativa->pivot->condicion ?? CondicionCorrelativa::Regular->value);

            if ($condicion === CondicionCorrelativa::Aprobada->value) {
                return ! $aprobadasLookup->has($correlativa->id);
            }

            return ! $aprobadasLookup->has($correlativa->id) && ! $regularesLookup->has($correlativa->id);
        })->values();
    }

    /**
     * @param  Collection<int, int>  $aprobadasIds
     * @param  Collection<int, int>  $regularesVigentesIds
     */
    public function cumpleParaCursar(
        Materia $materia,
        Collection $aprobadasIds,
        Collection $regularesVigentesIds,
    ): bool {
        return $this->correlativasFaltantesParaCursar($materia, $aprobadasIds, $regularesVigentesIds)->isEmpty();
    }

    /**
     * @param  Collection<int, int>  $aprobadasIds
     * @return Collection<int, Materia>
     */
    public function correlativasFaltantesParaRendir(Materia $materia, Collection $aprobadasIds): Collection
    {
        $aprobadasLookup = $aprobadasIds->flip();

        return $materia->correlativas
            ->filter(fn (Materia $correlativa): bool => ! $aprobadasLookup->has($correlativa->id))
            ->values();
    }
}
