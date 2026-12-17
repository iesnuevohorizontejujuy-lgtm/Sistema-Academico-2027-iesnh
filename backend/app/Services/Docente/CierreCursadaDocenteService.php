<?php

namespace App\Services\Docente;

use App\Actions\Academico\GuardarRegistroHistoriaAcademicaAction;
use App\Actions\Academico\RegistrarNotaAuditoriaAction;
use App\Enums\RegimenAprobacion;
use App\Enums\Turno;
use App\Models\AlumnoCurso;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Docente;
use App\Support\ValidadorCalificacionCursada;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CierreCursadaDocenteService
{
    public function __construct(
        private readonly RegistrarNotaAuditoriaAction $registrarNotaAuditoria,
        private readonly GuardarRegistroHistoriaAcademicaAction $guardarHistoriaAcademica,
    ) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function misCursos(Docente $docente, ?int $cicloLectivo = null): Collection
    {
        return Clase::query()
            ->where('docente_id', $docente->id)
            ->where('activa', true)
            ->when($cicloLectivo !== null, function ($query) use ($cicloLectivo): void {
                $query->whereHas('curso', fn ($q) => $q->where('ciclo_lectivo', $cicloLectivo));
            })
            ->with(['curso.carrera', 'curso.modulo.planEstudio', 'materia', 'horarios'])
            ->withCount([
                'cursadas as inscriptos_count',
                'cursadas as pendientes_cierre_count' => fn ($query) => $query->whereNull('cerrada_at'),
            ])
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Clase $clase): array => [
                'clase_id' => $clase->id,
                'ciclo_lectivo' => $clase->curso->ciclo_lectivo,
                'carrera' => $clase->curso->carrera->nombre,
                'plan' => $clase->curso->modulo->planEstudio->nombre,
                'modulo' => $clase->curso->modulo->nombre,
                'division' => $clase->curso->nombre,
                'turno' => $clase->curso->turno instanceof Turno ? $clase->curso->turno->value : (string) $clase->curso->turno,
                'materia_id' => $clase->materia->id,
                'materia' => $clase->materia->nombre,
                'regimen_aprobacion' => $clase->materia->regimen_aprobacion instanceof RegimenAprobacion
                    ? $clase->materia->regimen_aprobacion->value
                    : (string) $clase->materia->regimen_aprobacion,
                'es_practica_profesional' => (bool) $clase->materia->es_practica_profesional,
                'inscriptos_count' => (int) $clase->inscriptos_count,
                'pendientes_cierre_count' => (int) $clase->pendientes_cierre_count,
                'planilla_cerrada' => (int) $clase->inscriptos_count > 0 && (int) $clase->pendientes_cierre_count === 0,
            ]);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     */
    public function nominaClase(Docente $docente, Clase $clase): array
    {
        $this->assertOwnership($docente, $clase);

        $clase->loadMissing(['curso.carrera', 'curso.modulo', 'materia', 'horarios']);

        $cursadas = Cursada::query()
            ->where('clase_id', $clase->id)
            ->with('alumno')
            ->get()
            ->sortBy(static fn (Cursada $cursada): array => [
                $cursada->alumno->apellido,
                $cursada->alumno->nombre,
                $cursada->id,
            ])
            ->values();

        $practicaPagadaPorAlumno = $this->mapaPracticaPagada($clase, $cursadas->pluck('alumno_id'));

        return [
            'clase' => [
                'id' => $clase->id,
                'ciclo_lectivo' => $clase->curso->ciclo_lectivo,
                'carrera' => $clase->curso->carrera->nombre,
                'modulo' => $clase->curso->modulo->nombre,
                'division' => $clase->curso->nombre,
                'materia_id' => $clase->materia->id,
                'materia' => $clase->materia->nombre,
                'regimen_aprobacion' => $clase->materia->regimen_aprobacion instanceof RegimenAprobacion
                    ? $clase->materia->regimen_aprobacion->value
                    : (string) $clase->materia->regimen_aprobacion,
                'es_practica_profesional' => (bool) $clase->materia->es_practica_profesional,
            ],
            'nomina' => $cursadas->map(static function (Cursada $cursada) use ($clase, $practicaPagadaPorAlumno): array {
                $practicaPagada = (bool) ($practicaPagadaPorAlumno[$cursada->alumno_id] ?? false);

                return [
                    'cursada_id' => $cursada->id,
                    'alumno_id' => $cursada->alumno_id,
                    'dni' => $cursada->alumno->dni,
                    'apellido' => $cursada->alumno->apellido,
                    'nombre' => $cursada->alumno->nombre,
                    'tipo_inscripcion' => $cursada->tipo_inscripcion,
                    'estado' => $cursada->estado,
                    'nota_final' => $cursada->nota_final !== null ? (float) $cursada->nota_final : null,
                    'fecha_nota_final' => $cursada->fecha_nota_final?->toDateString(),
                    'vencimiento_regularidad' => $cursada->vencimiento_regularidad?->toDateString(),
                    'cerrada' => $cursada->cerrada_at !== null,
                    'practica_profesional_pagada' => $practicaPagada,
                    'habilitado_calificar_practica' => ! $clase->materia->es_practica_profesional || $practicaPagada,
                ];
            })->all(),
        ];
    }

    /**
     * @param  list<array{cursada_id: int, estado: string, nota_final?: float|int|null, fecha_nota_final?: string|null}>  $registros
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     */
    public function guardarNotasFinales(
        Docente $docente,
        Clase $clase,
        array $registros,
        bool $cerrarPlanilla = false,
        ?string $ip = null,
    ): array {
        $this->assertOwnership($docente, $clase);

        $clase->loadMissing(['curso', 'materia']);
        $regimen = $clase->materia->regimen_aprobacion instanceof RegimenAprobacion
            ? $clase->materia->regimen_aprobacion
            : RegimenAprobacion::from((string) $clase->materia->regimen_aprobacion);

        return DB::transaction(function () use ($docente, $clase, $regimen, $registros, $cerrarPlanilla, $ip): array {
            $cursadasIds = array_map(static fn (array $r): int => (int) $r['cursada_id'], $registros);

            $cursadasClase = Cursada::query()
                ->where('clase_id', $clase->id)
                ->with(['alumno', 'clase.materia'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $practicaPagadaPorAlumno = $this->mapaPracticaPagada($clase, $cursadasClase->pluck('alumno_id'));
            $procesadas = [];

            foreach ($registros as $idx => $item) {
                $cursadaId = (int) $item['cursada_id'];

                if (! $cursadasClase->has($cursadaId)) {
                    throw ValidationException::withMessages([
                        "registros.{$idx}.cursada_id" => ["La cursada #{$cursadaId} no pertenece a esta comisión."],
                    ]);
                }

                /** @var Cursada $cursada */
                $cursada = $cursadasClase->get($cursadaId);

                if ($cursada->cerrada_at !== null) {
                    throw ValidationException::withMessages([
                        "registros.{$idx}.cursada_id" => ['La planilla ya se encuentra cerrada; solicite rectificación a Preceptoría.'],
                    ]);
                }

                $estado = (string) $item['estado'];
                $nota = isset($item['nota_final']) && $item['nota_final'] !== ''
                    ? round((float) $item['nota_final'], 2)
                    : null;

                ValidadorCalificacionCursada::validar(
                    regimen: $regimen,
                    estado: $estado,
                    nota: $nota,
                    permitirEquivalencia: false,
                    fieldPrefix: "registros.{$idx}.estado",
                );

                if ($clase->materia->es_practica_profesional) {
                    $requierePago = $nota !== null || in_array($estado, ['promocionado', 'regularizado'], true);
                    $pagada = (bool) ($practicaPagadaPorAlumno[$cursada->alumno_id] ?? false);

                    if ($requierePago && ! $pagada) {
                        throw ValidationException::withMessages([
                            "registros.{$idx}.estado" => [
                                "El alumno {$cursada->alumno->apellido}, {$cursada->alumno->nombre} no tiene abonada la práctica profesional para ser calificado.",
                            ],
                        ]);
                    }
                }

                $estadoAnterior = $cursada->estado;
                $notaAnterior = $cursada->nota_final !== null ? (float) $cursada->nota_final : null;
                $fechaNota = $estado === 'ausente'
                    ? null
                    : ($item['fecha_nota_final'] ?? now()->toDateString());
                $vencimiento = $estado === 'regularizado'
                    ? ValidadorCalificacionCursada::calcularVencimientoRegularidad()
                    : null;

                $updateData = [
                    'estado' => $estado,
                    'nota_final' => $nota,
                    'fecha_nota_final' => $fechaNota,
                    'vencimiento_regularidad' => $vencimiento,
                ];

                if ($cerrarPlanilla) {
                    $updateData['cerrada_por_id'] = $docente->user_id;
                    $updateData['cerrada_at'] = now();
                }

                $cursada->update($updateData);

                if ($estadoAnterior !== $estado || $notaAnterior !== $nota || $cerrarPlanilla) {
                    $this->registrarNotaAuditoria->handle(
                        alumnoId: $cursada->alumno_id,
                        materiaId: $clase->materia_id,
                        origen: 'cierre_docente',
                        referenciaId: $cursada->id,
                        condicionAnterior: $estadoAnterior,
                        notaAnterior: $notaAnterior,
                        condicionNueva: $estado,
                        notaNueva: $nota,
                        actorId: $docente->user_id,
                        motivo: $cerrarPlanilla ? 'Cierre definitivo de planilla docente' : 'Carga de borrador de cierre docente',
                        ip: $ip,
                    );
                }

                if ($estado === 'promocionado') {
                    $this->guardarHistoriaAcademica->handle(
                        alumno: $cursada->alumno,
                        materia: $clase->materia,
                        condicionFinal: 'Promocion',
                        notaFinal: $nota,
                        fechaNotaFinal: $fechaNota,
                        cursadaId: $cursada->id,
                        sobrescribirAprobada: false,
                        actorId: $docente->user_id,
                        motivo: 'Consolidación automática por promoción en cursada',
                        origenAuditoria: 'cierre_docente_promocion',
                        ip: $ip,
                    );
                }

                $procesadas[] = [
                    'cursada_id' => $cursada->id,
                    'alumno_id' => $cursada->alumno_id,
                    'estado' => $cursada->estado,
                    'nota_final' => $cursada->nota_final !== null ? (float) $cursada->nota_final : null,
                    'cerrada' => $cursada->cerrada_at !== null,
                ];
            }

            if ($cerrarPlanilla) {
                $restantesCursando = $cursadasClase
                    ->filter(static fn (Cursada $c): bool => $c->estado === 'cursando' && $c->cerrada_at === null)
                    ->count();

                if ($restantesCursando > 0) {
                    throw ValidationException::withMessages([
                        'cerrar_planilla' => ['No se puede cerrar la planilla mientras queden alumnos en estado cursando sin calificar.'],
                    ]);
                }

                $cursadasClase
                    ->filter(static fn (Cursada $c): bool => $c->cerrada_at === null && ! in_array($c->id, $cursadasIds, true))
                    ->each(static function (Cursada $c) use ($docente): void {
                        $c->update([
                            'cerrada_por_id' => $docente->user_id,
                            'cerrada_at' => now(),
                        ]);
                    });
            }

            return [
                'clase_id' => $clase->id,
                'planilla_cerrada' => $cerrarPlanilla,
                'actualizadas' => count($procesadas),
                'registros' => $procesadas,
            ];
        });
    }

    /**
     * @throws AuthorizationException
     */
    private function assertOwnership(Docente $docente, Clase $clase): void
    {
        if ($clase->docente_id !== $docente->id) {
            throw new AuthorizationException('No tiene permisos para operar sobre esta comisión.');
        }
    }

    /**
     * @param  Collection<int, int>  $alumnoIds
     * @return array<int, bool>
     */
    private function mapaPracticaPagada(Clase $clase, Collection $alumnoIds): array
    {
        if ($alumnoIds->isEmpty()) {
            return [];
        }

        return AlumnoCurso::query()
            ->whereIn('alumno_id', $alumnoIds->unique()->values())
            ->where('ciclo_lectivo', $clase->curso->ciclo_lectivo)
            ->whereHas('curso', fn ($query) => $query->where('carrera_id', $clase->curso->carrera_id))
            ->get()
            ->groupBy('alumno_id')
            ->map(static fn (Collection $rows): bool => $rows->contains(
                static fn (AlumnoCurso $row): bool => $row->practica_profesional_pagada || $row->excepcion_matricula_por_id !== null,
            ))
            ->all();
    }
}
