<?php

namespace App\Services\Alumno;

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\TipoDocumentoAlumno;
use App\Models\Alumno;
use App\Models\AlumnoDocumento;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\DocumentoAlumnoActualizadoNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AlumnoDocumentoService
{
    public function subirDigital(
        Alumno $alumno,
        TipoDocumentoAlumno $tipoDocumento,
        UploadedFile $archivo,
    ): AlumnoDocumento {
        return DB::transaction(function () use ($alumno, $tipoDocumento, $archivo): AlumnoDocumento {
            /** @var AlumnoDocumento $documento */
            $documento = AlumnoDocumento::query()->firstOrCreate(
                [
                    'alumno_id' => $alumno->id,
                    'tipo_documento' => $tipoDocumento->value,
                ],
                [
                    'estado' => EstadoDocumentoAlumno::Pendiente,
                    'presentado_fisico' => false,
                ],
            );

            $documento = AlumnoDocumento::query()
                ->whereKey($documento->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($documento->estado === EstadoDocumentoAlumno::Verificado) {
                throw ValidationException::withMessages([
                    'tipo_documento' => ['Este documento ya fue verificado por preceptoría y no puede modificarse.'],
                ]);
            }

            $documento->addMedia($archivo)->toMediaCollection('archivo_documento');

            $documento->update([
                'estado' => EstadoDocumentoAlumno::PresentadoDigital,
                'observaciones' => null,
                'verificado_por_id' => null,
                'verificado_at' => null,
            ]);

            return $documento->fresh(['media', 'verificadoPor']) ?? $documento;
        });
    }

    public function actualizarEstadoPreceptor(
        AlumnoDocumento $documento,
        EstadoDocumentoAlumno $nuevoEstado,
        User $actor,
        bool $presentadoFisico = false,
        ?string $observaciones = null,
        ?string $ip = null,
    ): AlumnoDocumento {
        if ($nuevoEstado === EstadoDocumentoAlumno::Observado && blank($observaciones)) {
            throw ValidationException::withMessages([
                'observaciones' => ['Debe especificar las observaciones cuando el documento queda observado.'],
            ]);
        }

        return DB::transaction(function () use ($documento, $nuevoEstado, $actor, $presentadoFisico, $observaciones, $ip): AlumnoDocumento {
            /** @var AlumnoDocumento $bloqueado */
            $bloqueado = AlumnoDocumento::query()
                ->whereKey($documento->id)
                ->with('alumno.user')
                ->lockForUpdate()
                ->firstOrFail();

            $estadoAnterior = $bloqueado->estado instanceof EstadoDocumentoAlumno
                ? $bloqueado->estado->value
                : (string) $bloqueado->estado;

            $bloqueado->update([
                'estado' => $nuevoEstado,
                'presentado_fisico' => $presentadoFisico,
                'observaciones' => $observaciones,
                'verificado_por_id' => $nuevoEstado === EstadoDocumentoAlumno::Verificado ? $actor->id : null,
                'verificado_at' => $nuevoEstado === EstadoDocumentoAlumno::Verificado ? now() : null,
            ]);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'accion' => 'documento_alumno_actualizado',
                'entidad_tipo' => AlumnoDocumento::class,
                'entidad_id' => $bloqueado->id,
                'datos_antes' => [
                    'estado' => $estadoAnterior,
                    'presentado_fisico' => (bool) $documento->presentado_fisico,
                ],
                'datos_despues' => [
                    'estado' => $nuevoEstado->value,
                    'presentado_fisico' => $presentadoFisico,
                ],
                'motivo' => $observaciones,
                'ip' => $ip,
                'created_at' => now(),
            ]);

            $bloqueado->alumno?->user?->notify(new DocumentoAlumnoActualizadoNotification($bloqueado));

            return $bloqueado->fresh(['media', 'verificadoPor']) ?? $bloqueado;
        });
    }
}
