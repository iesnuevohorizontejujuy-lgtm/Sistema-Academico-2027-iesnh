<?php

namespace App\Services\Inscripcion;

use App\Models\AlumnoCurso;
use App\Models\AuditLog;
use App\Models\Clase;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\OrdenInscripcionMateria;
use App\Models\OrdenInscripcionMateriaItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CambiarCursoAlumnoService
{
    public function handle(AlumnoCurso $inscripcion, Curso $destino, User $actor, string $motivo): void
    {
        DB::transaction(function () use ($inscripcion, $destino, $actor, $motivo): void {
            $inscripcion = AlumnoCurso::query()->lockForUpdate()->findOrFail($inscripcion->id);
            $origen = Curso::query()->findOrFail($inscripcion->curso_id);
            $destino = Curso::query()->lockForUpdate()->findOrFail($destino->id);

            if ($origen->id === $destino->id || $origen->carrera_id !== $destino->carrera_id || $origen->modulo_id !== $destino->modulo_id || $inscripcion->ciclo_lectivo !== $destino->ciclo_lectivo || $destino->estado !== 'activo') {
                throw ValidationException::withMessages(['curso_destino_id' => 'Elegí un curso activo de la misma carrera, año y ciclo lectivo.']);
            }

            if (AlumnoCurso::query()->where('alumno_id', $inscripcion->alumno_id)->where('curso_id', $destino->id)->exists()) {
                throw ValidationException::withMessages(['curso_destino_id' => 'El alumno ya tiene una inscripción en el curso de destino. Debe revisarse antes de realizar el cambio.']);
            }

            $ordenes = OrdenInscripcionMateria::query()
                ->where('alumno_id', $inscripcion->alumno_id)
                ->where('ciclo_lectivo', $inscripcion->ciclo_lectivo)
                ->whereIn('status', ['approved', 'payment_pending', 'pending', 'in_process'])
                ->lockForUpdate()->pluck('id');

            $clasesOrigen = Clase::query()->where('curso_id', $origen->id)->pluck('id');
            $cursadas = Cursada::query()->where('alumno_id', $inscripcion->alumno_id)
                ->where('ciclo_lectivo', $inscripcion->ciclo_lectivo)
                ->whereIn('clase_id', $clasesOrigen)->lockForUpdate()->get();
            $items = OrdenInscripcionMateriaItem::query()->whereIn('orden_id', $ordenes)
                ->whereIn('clase_id', $clasesOrigen)->lockForUpdate()->get();

            if ($cursadas->contains(fn (Cursada $cursada): bool => $cursada->estado !== 'cursando' || $cursada->cerrada_at !== null || $cursada->nota_final !== null)) {
                throw ValidationException::withMessages(['curso_destino_id' => 'Hay cursadas cerradas o con nota final. Revisá su situación antes de cambiar el curso.']);
            }

            $clasesPorId = Clase::query()->whereIn('id', $clasesOrigen)->get()->keyBy('id');
            $materias = $cursadas->pluck('clase_id')->merge($items->pluck('clase_id'))
                ->unique()->map(fn ($id) => $clasesPorId->get($id)->materia_id)->unique();
            $destinos = Clase::query()->where('curso_id', $destino->id)
                ->where('activa', true)->whereIn('materia_id', $materias)
                ->lockForUpdate()->get()->keyBy('materia_id');

            if ($destinos->count() !== $materias->count()) {
                throw ValidationException::withMessages(['curso_destino_id' => 'Faltan comisiones activas para alguna materia en el curso de destino. Crealas antes de realizar el cambio.']);
            }

            foreach ($destinos as $nuevaClase) {
                if (Cursada::query()->where('alumno_id', $inscripcion->alumno_id)->where('ciclo_lectivo', $inscripcion->ciclo_lectivo)->where('clase_id', $nuevaClase->id)->exists()) {
                    throw ValidationException::withMessages(['curso_destino_id' => 'El alumno ya tiene una cursada en una comisión de destino. Revisá las inscripciones duplicadas.']);
                }

                if ($nuevaClase->cupo_maximo !== null && $nuevaClase->cursadas()->where('ciclo_lectivo', $inscripcion->ciclo_lectivo)->where('estado', 'cursando')->count() >= $nuevaClase->cupo_maximo) {
                    throw ValidationException::withMessages(['curso_destino_id' => 'Una comisión de destino no tiene cupo disponible.']);
                }
            }

            $cambios = [];
            foreach ($cursadas as $cursada) {
                $claseAnterior = $cursada->clase_id;
                $nuevaClase = $destinos->get($clasesPorId->get($claseAnterior)->materia_id);
                $cursada->update(['clase_id' => $nuevaClase->id]);
                $cambios[] = ['cursada_id' => $cursada->id, 'clase_origen_id' => $claseAnterior, 'clase_destino_id' => $nuevaClase->id];
            }

            foreach ($items as $item) {
                $item->update(['clase_id' => $destinos->get($clasesPorId->get($item->clase_id)->materia_id)->id]);
            }

            $inscripcion->update(['curso_id' => $destino->id]);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'accion' => 'cambio_curso_alumno',
                'entidad_tipo' => AlumnoCurso::class,
                'entidad_id' => $inscripcion->id,
                'datos_antes' => ['curso_id' => $origen->id],
                'datos_despues' => ['curso_id' => $destino->id, 'cursadas' => $cambios, 'items_actualizados' => $items->pluck('id')->all()],
                'motivo' => $motivo,
            ]);
        });
    }
}
