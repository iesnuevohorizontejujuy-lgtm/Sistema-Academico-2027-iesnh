<?php

namespace App\Services\Docente;

use App\Actions\Mesas\CerrarMesaExamenAction;
use App\Actions\Mesas\RegistrarNotaInscripcionMesaAction;
use App\Enums\LlamadoExamen;
use App\Models\Docente;
use App\Models\InscripcionMesa;
use App\Models\MesaExamen;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

class MesaDocenteService
{
    public function __construct(
        private readonly RegistrarNotaInscripcionMesaAction $registrarNotaAction,
        private readonly CerrarMesaExamenAction $cerrarMesaAction,
    ) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function misMesas(Docente $docente): Collection
    {
        return MesaExamen::query()
            ->where(function ($query) use ($docente): void {
                $query->where('presidente_id', $docente->id)
                    ->orWhere('vocal1_id', $docente->id)
                    ->orWhere('vocal2_id', $docente->id);
            })
            ->with([
                'convocatoria:id,nombre',
                'materia.carrera:id,nombre',
                'materia.modulo.planEstudio.carrera:id,nombre',
                'presidente:id,apellido,nombre',
                'vocal1:id,apellido,nombre',
                'vocal2:id,apellido,nombre',
            ])
            ->withCount('inscripciones')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get()
            ->map(fn (MesaExamen $mesa): array => $this->formatearResumenMesa($mesa, $docente));
    }

    /**
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     */
    public function detalleMesa(Docente $docente, MesaExamen $mesa): array
    {
        $this->assertTribunal($docente, $mesa);

        $mesa->loadMissing([
            'convocatoria:id,nombre',
            'materia.carrera:id,nombre',
            'materia.modulo.planEstudio.carrera:id,nombre',
            'presidente:id,apellido,nombre',
            'vocal1:id,apellido,nombre',
            'vocal2:id,apellido,nombre',
            'inscripciones' => fn ($query) => $query
                ->with('alumno:id,dni,apellido,nombre')
                ->orderBy('id'),
        ]);

        $inscripciones = $mesa->inscripciones
            ->sortBy(static fn (InscripcionMesa $inscripcion): array => [
                mb_strtolower((string) $inscripcion->alumno?->apellido, 'UTF-8'),
                mb_strtolower((string) $inscripcion->alumno?->nombre, 'UTF-8'),
                $inscripcion->id,
            ])
            ->values()
            ->map(static fn (InscripcionMesa $inscripcion): array => [
                'id' => $inscripcion->id,
                'alumno_id' => $inscripcion->alumno_id,
                'alumno' => $inscripcion->alumno ? [
                    'id' => $inscripcion->alumno->id,
                    'dni' => $inscripcion->alumno->dni,
                    'apellido' => $inscripcion->alumno->apellido,
                    'nombre' => $inscripcion->alumno->nombre,
                ] : null,
                'condicion_inscripcion' => $inscripcion->condicion_inscripcion,
                'estado' => $inscripcion->estado,
                'nota' => $inscripcion->nota !== null ? (float) $inscripcion->nota : null,
                'libro' => $inscripcion->libro,
                'folio' => $inscripcion->folio,
                'observaciones' => $inscripcion->observaciones,
            ])
            ->all();

        return [
            ...$this->formatearResumenMesa($mesa, $docente),
            'inscripciones_mesa' => $inscripciones,
        ];
    }

    /**
     * @throws AuthorizationException
     */
    public function guardarNota(
        Docente $docente,
        MesaExamen $mesa,
        int $inscripcionMesaId,
        ?string $estado,
        ?float $nota,
        ?string $libro,
        ?string $folio,
        ?string $observaciones,
        User $actor,
        ?string $ip = null,
    ): InscripcionMesa {
        $this->assertTribunal($docente, $mesa);

        /** @var InscripcionMesa|null $inscripcion */
        $inscripcion = InscripcionMesa::query()
            ->whereKey($inscripcionMesaId)
            ->where('mesa_examen_id', $mesa->id)
            ->first();

        abort_if($inscripcion === null, 404);

        $estadoResuelto = $estado;

        if ($estadoResuelto === null && $nota !== null) {
            $estadoResuelto = $nota >= 4.0 ? 'aprobado' : 'aplazado';
        }

        return $this->registrarNotaAction->handle(
            inscripcionMesa: $inscripcion,
            estado: (string) $estadoResuelto,
            nota: $nota,
            libro: $libro,
            folio: $folio,
            observaciones: $observaciones,
            actor: $actor,
            ip: $ip,
        );
    }

    /**
     * @return array{mesa_id: int, aprobados_consolidados: int, ausentes_marcados: int, actas_cerradas: int}
     *
     * @throws AuthorizationException
     */
    public function cerrarMesa(Docente $docente, MesaExamen $mesa, User $actor, ?string $ip = null): array
    {
        $this->assertTribunal($docente, $mesa);

        return $this->cerrarMesaAction->handle(
            mesaExamen: $mesa,
            actor: $actor,
            ip: $ip,
        );
    }

    /**
     * @throws AuthorizationException
     */
    private function assertTribunal(Docente $docente, MesaExamen $mesa): void
    {
        $esIntegrante = (int) $mesa->presidente_id === $docente->id
            || (int) $mesa->vocal1_id === $docente->id
            || (int) $mesa->vocal2_id === $docente->id;

        if (! $esIntegrante) {
            throw new AuthorizationException('No integrás el tribunal examinador de esta mesa.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatearResumenMesa(MesaExamen $mesa, Docente $docente): array
    {
        $llamadoValue = $mesa->llamado instanceof LlamadoExamen
            ? $mesa->llamado->value
            : (string) $mesa->llamado;

        $rolTribunal = match (true) {
            (int) $mesa->presidente_id === $docente->id => 'presidente',
            (int) $mesa->vocal1_id === $docente->id => 'vocal1',
            default => 'vocal2',
        };

        return [
            'id' => $mesa->id,
            'estado' => $mesa->estado,
            'fecha' => $mesa->fecha?->toDateString(),
            'hora' => $mesa->hora,
            'aula' => $mesa->aula,
            'llamado' => $llamadoValue,
            'turno' => $mesa->turno,
            'ciclo_lectivo' => $mesa->ciclo_lectivo,
            'rol_tribunal' => $rolTribunal,
            'inscriptos_count' => $mesa->inscripciones_count ?? ($mesa->relationLoaded('inscripciones') ? $mesa->inscripciones->count() : 0),
            'convocatoria' => $mesa->convocatoria ? [
                'id' => $mesa->convocatoria->id,
                'nombre' => $mesa->convocatoria->nombre,
            ] : null,
            'materia' => $mesa->materia ? [
                'id' => $mesa->materia->id,
                'nombre' => $mesa->materia->nombre,
                'carrera' => $mesa->materia->carrera?->nombre ?? $mesa->materia->modulo?->planEstudio?->carrera?->nombre,
            ] : null,
            'presidente' => $mesa->presidente ? [
                'id' => $mesa->presidente->id,
                'apellido' => $mesa->presidente->apellido,
                'nombre' => $mesa->presidente->nombre,
            ] : null,
            'vocal1' => $mesa->vocal1 ? [
                'id' => $mesa->vocal1->id,
                'apellido' => $mesa->vocal1->apellido,
                'nombre' => $mesa->vocal1->nombre,
            ] : null,
            'vocal2' => $mesa->vocal2 ? [
                'id' => $mesa->vocal2->id,
                'apellido' => $mesa->vocal2->apellido,
                'nombre' => $mesa->vocal2->nombre,
            ] : null,
        ];
    }
}
