<?php

namespace App\Services\External;

use App\Models\Carrera;
use App\Models\Modulo;
use App\Models\OdijCarreraEquivalencia;
use App\Models\PlanEstudio;
use App\Support\AsocodijNombreNormalizer;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class OdijEquivalenciaResolver
{
    /**
     * @var EloquentCollection<int, Carrera>|null
     */
    private ?EloquentCollection $carrerasCache = null;

    /**
     * @var EloquentCollection<int, OdijCarreraEquivalencia>|null
     */
    private ?EloquentCollection $equivalenciasCache = null;

    public function clearCache(): void
    {
        $this->carrerasCache = null;
        $this->equivalenciasCache = null;
    }

    /**
     * @return array{carrera: Carrera, plan: PlanEstudio, equivalencia: ?OdijCarreraEquivalencia}|null
     */
    public function resolverCarreraYPlan(string $carreraExterna, int $periodo, ?int $odijCarreraId = null): ?array
    {
        $claveExterna = AsocodijNombreNormalizer::carrera($carreraExterna);
        $equivalencias = $this->equivalenciasActivas()->filter(
            fn (OdijCarreraEquivalencia $eq): bool => $eq->periodo_desde <= $periodo && $eq->periodo_hasta >= $periodo,
        );

        if ($odijCarreraId !== null) {
            $eqPorCodigo = $equivalencias->firstWhere('codigo_externo', (string) $odijCarreraId);

            if ($eqPorCodigo !== null && $eqPorCodigo->carrera !== null && $eqPorCodigo->planEstudio !== null) {
                return [
                    'carrera' => $eqPorCodigo->carrera,
                    'plan' => $eqPorCodigo->planEstudio,
                    'equivalencia' => $eqPorCodigo,
                ];
            }
        }

        if ($claveExterna !== '') {
            $eqPorNombre = $equivalencias->firstWhere('clave_externa', $claveExterna);

            if ($eqPorNombre !== null && $eqPorNombre->carrera !== null && $eqPorNombre->planEstudio !== null) {
                return [
                    'carrera' => $eqPorNombre->carrera,
                    'plan' => $eqPorNombre->planEstudio,
                    'equivalencia' => $eqPorNombre,
                ];
            }
        }

        $carrera = null;

        if ($odijCarreraId !== null) {
            $carrera = $this->carrerasActivas()->firstWhere('odij_id', $odijCarreraId);
        }

        if ($carrera === null && $claveExterna !== '') {
            $coincidencias = $this->carrerasActivas()->filter(
                fn (Carrera $item): bool => AsocodijNombreNormalizer::carrera($item->nombre) === $claveExterna,
            );

            if ($coincidencias->count() === 1) {
                $carrera = $coincidencias->first();
            }
        }

        if ($carrera === null) {
            return null;
        }

        $plan = $this->seleccionarPlanParaPeriodo($carrera, $periodo);

        if ($plan === null) {
            return null;
        }

        return [
            'carrera' => $carrera,
            'plan' => $plan,
            'equivalencia' => null,
        ];
    }

    public function resolverModulo(PlanEstudio $plan, string $cursoExterno, ?OdijCarreraEquivalencia $equivalencia = null): ?Modulo
    {
        $claveCurso = AsocodijNombreNormalizer::curso($cursoExterno);

        if ($equivalencia !== null && $claveCurso !== '') {
            $cursoEq = $equivalencia->cursoEquivalencias->firstWhere('clave_externa', $claveCurso);

            if ($cursoEq !== null && $cursoEq->modulo !== null) {
                if ($cursoEq->modulo->plan_estudio_id === $plan->id) {
                    return $cursoEq->modulo;
                }

                $moduloMismoOrden = $plan->modulos->firstWhere('orden', $cursoEq->modulo->orden);

                if ($moduloMismoOrden !== null) {
                    return $moduloMismoOrden;
                }
            }
        }

        $orden = AsocodijNombreNormalizer::extraerOrdenCurso($cursoExterno);

        if ($orden === null) {
            return null;
        }

        return $plan->modulos->firstWhere('orden', $orden);
    }

    public function seleccionarPlanParaPeriodo(Carrera $carrera, int $periodo): ?PlanEstudio
    {
        $planes = $carrera->planesEstudio;

        if ($planes->isEmpty()) {
            return null;
        }

        $vigente = $planes->first(function (PlanEstudio $plan) use ($periodo): bool {
            $desdeOk = $plan->cohorte_desde === null || $plan->cohorte_desde <= $periodo;
            $hastaOk = $plan->cohorte_hasta === null || $plan->cohorte_hasta >= $periodo;

            return $desdeOk && $hastaOk;
        });

        if ($vigente !== null) {
            return $vigente;
        }

        return $planes->firstWhere('activo', true) ?? $planes->first();
    }

    /**
     * @return EloquentCollection<int, Carrera>
     */
    private function carrerasActivas(): EloquentCollection
    {
        if ($this->carrerasCache === null) {
            $this->carrerasCache = Carrera::query()
                ->where('activa', true)
                ->with([
                    'planesEstudio' => fn ($query) => $query->orderByDesc('activo')->orderByDesc('id'),
                    'planesEstudio.modulos',
                ])
                ->orderBy('id')
                ->get();
        }

        return $this->carrerasCache;
    }

    /**
     * @return EloquentCollection<int, OdijCarreraEquivalencia>
     */
    private function equivalenciasActivas(): EloquentCollection
    {
        if ($this->equivalenciasCache === null) {
            $this->equivalenciasCache = OdijCarreraEquivalencia::query()
                ->activas()
                ->with([
                    'carrera',
                    'planEstudio.modulos',
                    'cursoEquivalencias' => fn ($query) => $query->activas()->with('modulo'),
                ])
                ->orderBy('id')
                ->get();
        }

        return $this->equivalenciasCache;
    }
}
