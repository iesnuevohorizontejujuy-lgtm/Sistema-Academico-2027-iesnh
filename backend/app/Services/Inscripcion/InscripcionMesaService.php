<?php

namespace App\Services\Inscripcion;

use App\Enums\LlamadoExamen;
use App\Enums\RegimenAprobacion;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\ConvocatoriaExamen;
use App\Models\Cursada;
use App\Models\FichaPermisoExamenItem;
use App\Models\InscripcionMesa;
use App\Models\Materia;
use App\Models\MesaExamen;
use Carbon\CarbonInterface;

class InscripcionMesaService
{
    public function __construct(
        private readonly EvaluadorCorrelativasService $evaluadorCorrelativas,
    ) {}

    public function convocatoriaVigente(?CarbonInterface $ahora = null): ?ConvocatoriaExamen
    {
        return ConvocatoriaExamen::query()
            ->vigente($ahora)
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function mesasDisponibles(
        Alumno $alumno,
        ?int $carreraId = null,
        ?ConvocatoriaExamen $convocatoria = null,
        ?CarbonInterface $ahora = null,
    ): array {
        $momento = $ahora ?? now();
        $convocatoria ??= $this->convocatoriaVigente($momento);

        if ($convocatoria === null) {
            return [
                'habilitado' => false,
                'motivo_bloqueo' => 'No existe una convocatoria de mesas de examen habilitada actualmente.',
                'convocatoria' => null,
                'carrera' => null,
                'materias' => [],
                'materias_bloqueadas_correlativas' => [],
            ];
        }

        if ($alumno->estado !== 'activo') {
            return [
                'habilitado' => false,
                'motivo_bloqueo' => 'El alumno no se encuentra en estado activo para inscribirse a mesas.',
                'convocatoria' => $this->formatearConvocatoria($convocatoria),
                'carrera' => null,
                'materias' => [],
                'materias_bloqueadas_correlativas' => [],
            ];
        }

        $alumnoCarrera = $this->resolverAlumnoCarrera($alumno, $carreraId);

        if ($alumnoCarrera === null || $alumnoCarrera->planEstudio === null) {
            return [
                'habilitado' => false,
                'motivo_bloqueo' => 'El alumno no posee una carrera o plan de estudios activo.',
                'convocatoria' => $this->formatearConvocatoria($convocatoria),
                'carrera' => null,
                'materias' => [],
                'materias_bloqueadas_correlativas' => [],
            ];
        }

        $aprobadasIds = $this->evaluadorCorrelativas->materiasAprobadasIds($alumno);
        $aprobadasLookup = $aprobadasIds->flip();
        $regularesVigentesIds = $this->evaluadorCorrelativas->materiasRegularesVigentesIds($alumno, $momento);
        $regularesLookup = $regularesVigentesIds->flip();

        $cursadasAlumno = Cursada::query()
            ->whereBelongsTo($alumno)
            ->with('clase:id,materia_id')
            ->orderByDesc('ciclo_lectivo')
            ->orderByDesc('id')
            ->get();

        $cursadasPorMateria = $cursadasAlumno->groupBy(
            static fn (Cursada $cursada): int => (int) $cursada->clase->materia_id,
        );

        $materiasPlan = Materia::query()
            ->where('carrera_id', $alumnoCarrera->carrera_id)
            ->where('activa', true)
            ->whereHas('modulo', fn ($query) => $query->where('plan_estudio_id', $alumnoCarrera->plan_estudio_id))
            ->with(['modulo', 'correlativas'])
            ->orderBy('anio')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $mesasYaInscriptasIds = InscripcionMesa::query()
            ->whereBelongsTo($alumno)
            ->whereIn('estado', ['inscripto', 'aprobado'])
            ->pluck('mesa_examen_id')
            ->flip();

        $inscripcionesConvocatoriaMateriasIds = InscripcionMesa::query()
            ->whereBelongsTo($alumno)
            ->whereIn('estado', ['inscripto', 'aprobado'])
            ->whereHas('mesaExamen', fn ($query) => $query->where('convocatoria_id', $convocatoria->id))
            ->with('mesaExamen:id,materia_id')
            ->get()
            ->pluck('mesaExamen.materia_id')
            ->filter();

        $fichasActivasItems = FichaPermisoExamenItem::query()
            ->whereHas('ficha', function ($query) use ($alumno, $convocatoria): void {
                $query->whereBelongsTo($alumno)
                    ->where('convocatoria_id', $convocatoria->id)
                    ->whereIn('status', ['payment_pending', 'pending', 'in_process', 'approved']);
            })
            ->get(['mesa_examen_id', 'materia_id']);

        $mesasEnFichasActivasIds = $fichasActivasItems->pluck('mesa_examen_id')->flip();
        $materiasActivasEnConvocatoriaIds = $inscripcionesConvocatoriaMateriasIds
            ->merge($fichasActivasItems->pluck('materia_id'))
            ->unique()
            ->values();
        $materiasActivasEnConvocatoriaLookup = $materiasActivasEnConvocatoriaIds->flip();
        $mesasActivasEnConvocatoriaCount = $fichasActivasItems->pluck('mesa_examen_id')
            ->merge(
                InscripcionMesa::query()
                    ->whereBelongsTo($alumno)
                    ->whereIn('estado', ['inscripto', 'aprobado'])
                    ->whereHas('mesaExamen', fn ($query) => $query->where('convocatoria_id', $convocatoria->id))
                    ->pluck('mesa_examen_id'),
            )
            ->unique()
            ->count();

        $llamadosHabilitados = $convocatoria->cantidad_llamados <= 1
            ? [LlamadoExamen::PrimerLlamado->value]
            : [LlamadoExamen::PrimerLlamado->value, LlamadoExamen::SegundoLlamado->value];

        $mesasPorMateria = MesaExamen::query()
            ->where('convocatoria_id', $convocatoria->id)
            ->whereIn('materia_id', $materiasPlan->pluck('id'))
            ->where('estado', 'abierta')
            ->whereIn('llamado', $llamadosHabilitados)
            ->where(function ($query) use ($momento): void {
                $query->whereNull('fecha_limite_inscripcion')
                    ->orWhere('fecha_limite_inscripcion', '>=', $momento);
            })
            ->with(['presidente', 'vocal1', 'vocal2'])
            ->orderBy('fecha')
            ->orderBy('hora')
            ->orderBy('id')
            ->get()
            ->groupBy('materia_id');

        $habilitadas = [];
        $bloqueadas = [];

        foreach ($materiasPlan as $materia) {
            if ($aprobadasLookup->has($materia->id)) {
                continue;
            }

            if (! $convocatoria->permite_multiples_llamados_misma_materia && $materiasActivasEnConvocatoriaLookup->has($materia->id)) {
                continue;
            }

            $esPromocional = ($materia->regimen_aprobacion instanceof RegimenAprobacion
                ? $materia->regimen_aprobacion
                : RegimenAprobacion::from((string) $materia->regimen_aprobacion)) === RegimenAprobacion::Promocional;

            $cursadasMateria = $cursadasPorMateria->get($materia->id, collect());
            $cursadaRegularVigente = $regularesLookup->has($materia->id)
                ? $cursadasMateria->firstWhere('estado', 'regularizado')
                : null;
            $cursadaLibre = $cursadasMateria->firstWhere('estado', 'libre');

            $condicion = null;
            $cursadaId = null;

            if ($cursadaRegularVigente !== null) {
                $condicion = 'regular';
                $cursadaId = $cursadaRegularVigente->id;
            } elseif (! $esPromocional && $cursadaLibre !== null) {
                $condicion = 'libre';
                $cursadaId = $cursadaLibre->id;
            } elseif (! $esPromocional && $cursadasMateria->isEmpty() && $convocatoria->permite_libre_sin_cursada) {
                $condicion = 'libre';
            }

            if ($condicion === null) {
                continue;
            }

            $faltantes = $this->evaluadorCorrelativas->correlativasFaltantesParaRendir($materia, $aprobadasIds);

            if ($faltantes->isNotEmpty()) {
                $bloqueadas[] = [
                    'materia_id' => $materia->id,
                    'nombre' => $materia->nombre,
                    'anio' => $materia->anio,
                    'modulo' => $materia->modulo->nombre,
                    'correlativas_faltantes' => $faltantes->map(static fn (Materia $corr): array => [
                        'id' => $corr->id,
                        'nombre' => $corr->nombre,
                    ])->values()->all(),
                ];

                continue;
            }

            $mesasMateria = $mesasPorMateria->get($materia->id, collect())
                ->reject(static fn (MesaExamen $mesa): bool => $mesasYaInscriptasIds->has($mesa->id) || $mesasEnFichasActivasIds->has($mesa->id))
                ->values();

            if ($mesasMateria->isEmpty()) {
                continue;
            }

            $habilitadas[] = [
                'materia_id' => $materia->id,
                'codigo' => $materia->codigo,
                'nombre' => $materia->nombre,
                'anio' => $materia->anio,
                'modulo' => $materia->modulo->nombre,
                'condicion' => $condicion,
                'cursada_id' => $cursadaId,
                'mesas' => $mesasMateria->map(static function (MesaExamen $mesa): array {
                    $llamadoEnum = $mesa->llamado instanceof LlamadoExamen
                        ? $mesa->llamado
                        : LlamadoExamen::from((string) $mesa->llamado);

                    return [
                        'mesa_examen_id' => $mesa->id,
                        'fecha' => $mesa->fecha?->toDateString(),
                        'hora' => $mesa->hora,
                        'fecha_limite_inscripcion' => $mesa->fecha_limite_inscripcion?->toIso8601String(),
                        'llamado' => $llamadoEnum->value,
                        'llamado_label' => $llamadoEnum->label(),
                        'turno' => $mesa->turno,
                        'aula' => $mesa->aula,
                        'tribunal' => array_values(array_filter([
                            $mesa->presidente ? "{$mesa->presidente->apellido}, {$mesa->presidente->nombre}" : null,
                            $mesa->vocal1 ? "{$mesa->vocal1->apellido}, {$mesa->vocal1->nombre}" : null,
                            $mesa->vocal2 ? "{$mesa->vocal2->apellido}, {$mesa->vocal2->nombre}" : null,
                        ])),
                    ];
                })->all(),
            ];
        }

        return [
            'habilitado' => true,
            'motivo_bloqueo' => null,
            'convocatoria' => $this->formatearConvocatoria($convocatoria, $mesasActivasEnConvocatoriaCount),
            'carrera' => [
                'id' => $alumnoCarrera->carrera->id,
                'nombre' => $alumnoCarrera->carrera->nombre,
                'plan_estudio_id' => $alumnoCarrera->plan_estudio_id,
                'plan_nombre' => $alumnoCarrera->planEstudio->nombre,
            ],
            'materias' => $habilitadas,
            'materias_bloqueadas_correlativas' => $bloqueadas,
        ];
    }

    public function resolverAlumnoCarrera(Alumno $alumno, ?int $carreraId = null): ?AlumnoCarrera
    {
        return AlumnoCarrera::query()
            ->whereBelongsTo($alumno)
            ->where('estado', 'activo')
            ->when($carreraId !== null, fn ($query) => $query->where('carrera_id', $carreraId))
            ->with(['carrera', 'planEstudio'])
            ->orderBy('id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatearConvocatoria(ConvocatoriaExamen $convocatoria, int $inscriptasEnConvocatoria = 0): array
    {
        return [
            'id' => $convocatoria->id,
            'nombre' => $convocatoria->nombre,
            'fecha_inicio' => $convocatoria->fecha_inicio?->toIso8601String(),
            'fecha_fin' => $convocatoria->fecha_fin?->toIso8601String(),
            'monto' => (float) $convocatoria->monto,
            'modo_cobro' => $convocatoria->modo_cobro,
            'cantidad_llamados' => $convocatoria->cantidad_llamados,
            'permite_multiples_llamados_misma_materia' => (bool) $convocatoria->permite_multiples_llamados_misma_materia,
            'permite_libre_sin_cursada' => (bool) $convocatoria->permite_libre_sin_cursada,
            'max_materias_por_ficha' => $convocatoria->max_materias_por_ficha,
            'inscriptas_en_convocatoria' => $inscriptasEnConvocatoria,
            'mensaje' => $convocatoria->mensaje,
        ];
    }
}
