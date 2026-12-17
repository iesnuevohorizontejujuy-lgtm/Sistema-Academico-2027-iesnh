<?php

namespace App\Services\Tramites;

use App\Enums\EstadoTramiteAcademico;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AuditLog;
use App\Models\Carrera;
use App\Models\TipoTramite;
use App\Models\TramiteAcademico;
use App\Models\TramiteEvento;
use App\Models\User;
use App\Notifications\EstadoTramiteActualizadoNotification;
use App\Services\Analiticos\CertificadoAnaliticoPdfService;
use App\Services\Analiticos\SituacionAcademicaService;
use App\Services\Inscripcion\InscripcionMateriaService;
use App\Services\Pagos\MercadoPagoCheckoutService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TramiteAcademicoService
{
    /**
     * @var list<string>
     */
    private const TIPOS_UNICOS_EN_CURSO = [
        'begu',
        'begup',
        'analitico_completo',
        'titulo_en_tramite',
    ];

    /**
     * @var list<string>
     */
    private const TIPOS_CON_PDF_GENERADO = [
        'analitico_parcial',
        'analitico_completo',
        'certificado_regular',
        'titulo_en_tramite',
    ];

    public function __construct(
        private readonly MercadoPagoCheckoutService $checkoutService,
        private readonly ValidacionTituloService $validacionTituloService,
        private readonly CertificadoAnaliticoPdfService $analiticoPdfService,
        private readonly ConstanciaTramitePdfService $constanciaPdfService,
        private readonly InscripcionMateriaService $inscripcionMateriaService,
        private readonly SituacionAcademicaService $situacionAcademicaService,
    ) {}

    /**
     * @param  array<string, mixed>  $datosSolicitud
     */
    public function solicitar(
        Alumno $alumno,
        TipoTramite $tipoTramite,
        Carrera $carrera,
        array $datosSolicitud = [],
        ?string $baseUrl = null,
    ): TramiteAcademico {
        if (! $tipoTramite->activo) {
            throw ValidationException::withMessages([
                'tipo_tramite_id' => ['El tipo de trámite seleccionado no se encuentra habilitado actualmente.'],
            ]);
        }

        /** @var AlumnoCarrera|null $alumnoCarrera */
        $alumnoCarrera = AlumnoCarrera::query()
            ->where('alumno_id', $alumno->id)
            ->where('carrera_id', $carrera->id)
            ->where('estado', 'activo')
            ->first();

        if ($alumnoCarrera === null) {
            throw ValidationException::withMessages([
                'carrera_id' => ['El alumno no registra inscripción activa en la carrera seleccionada.'],
            ]);
        }

        if ($tipoTramite->requiere_legajo_completo || $tipoTramite->requiere_plan_completo) {
            $validacion = $this->validacionTituloService->validarParaEgreso(
                alumno: $alumno,
                carreraId: $carrera->id,
                requiereLegajo: (bool) $tipoTramite->requiere_legajo_completo,
                requierePlan: (bool) $tipoTramite->requiere_plan_completo,
            );

            if (! $validacion['valido']) {
                throw ValidationException::withMessages([
                    'tipo_tramite_id' => $validacion['errores'],
                ]);
            }
        }

        $cicloVigente = $this->inscripcionMateriaService->periodoVigente()?->ciclo_lectivo ?? now()->year;

        if ($tipoTramite->codigo === 'certificado_regular') {
            $cursaEnCiclo = $alumno->alumnoCursos()
                ->where('ciclo_lectivo', $cicloVigente)
                ->exists()
                || $alumno->cursadas()
                    ->where('ciclo_lectivo', $cicloVigente)
                    ->whereIn('estado', ['cursando', 'regular', 'promocionado'])
                    ->exists();

            if (! $cursaEnCiclo) {
                throw ValidationException::withMessages([
                    'tipo_tramite_id' => ['El estudiante no registra cursado activo en el ciclo lectivo vigente.'],
                ]);
            }
        }

        if (in_array($tipoTramite->codigo, self::TIPOS_UNICOS_EN_CURSO, true)) {
            $existeEnCurso = TramiteAcademico::query()
                ->where('alumno_id', $alumno->id)
                ->where('carrera_id', $carrera->id)
                ->where('tipo_tramite_id', $tipoTramite->id)
                ->whereNotIn('estado', [
                    EstadoTramiteAcademico::Entregado->value,
                    EstadoTramiteAcademico::Rechazado->value,
                ])
                ->exists();

            if ($existeEnCurso) {
                throw ValidationException::withMessages([
                    'tipo_tramite_id' => ['Ya posee un trámite de este tipo en curso para la carrera seleccionada.'],
                ]);
            }
        }

        $alumno->loadMissing(['localidad', 'user']);
        $snapshotSolicitud = $this->armarSnapshotSolicitud($alumno, $carrera, $datosSolicitud, $cicloVigente);

        $requierePago = (bool) $tipoTramite->requiere_pago && (float) $tipoTramite->monto > 0;
        $estadoInicial = $requierePago
            ? EstadoTramiteAcademico::PendientePago
            : EstadoTramiteAcademico::Solicitado;

        $tramite = DB::transaction(function () use (
            $alumno,
            $carrera,
            $alumnoCarrera,
            $tipoTramite,
            $estadoInicial,
            $snapshotSolicitud,
            $requierePago,
        ): TramiteAcademico {
            $tramite = TramiteAcademico::query()->create([
                'codigo_seguimiento' => 'TRM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'public_token' => (string) Str::uuid(),
                'alumno_id' => $alumno->id,
                'carrera_id' => $carrera->id,
                'plan_estudio_id' => $alumnoCarrera->plan_estudio_id,
                'tipo_tramite_id' => $tipoTramite->id,
                'estado' => $estadoInicial,
                'datos_solicitud' => $snapshotSolicitud,
                'pago_status' => $requierePago ? 'pending' : null,
                'monto' => $requierePago ? (float) $tipoTramite->monto : 0,
            ]);

            TramiteEvento::query()->create([
                'tramite_id' => $tramite->id,
                'estado_anterior' => null,
                'estado_nuevo' => $estadoInicial,
                'comentario' => 'Solicitud iniciada por el estudiante.',
                'actor_id' => $alumno->user_id,
                'created_at' => now(),
            ]);

            return $tramite;
        });

        if ($requierePago) {
            $appBaseUrl = rtrim($baseUrl ?: (string) config('app.url'), '/');

            $preference = $this->checkoutService->createPreference(
                externalReference: 'tramite_'.$tramite->public_token,
                title: "{$tipoTramite->nombre} — {$tramite->codigo_seguimiento}",
                description: "Trámite académico {$tipoTramite->nombre} ({$carrera->nombre})",
                amount: (float) $tipoTramite->monto,
                payerEmail: $alumno->email ?? $alumno->user?->email ?? 'sin-email@iesnh.edu.ar',
                payerName: "{$alumno->apellido}, {$alumno->nombre}",
                backUrls: [
                    'success' => "{$appBaseUrl}/tramites/{$tramite->public_token}?pago=success",
                    'pending' => "{$appBaseUrl}/tramites/{$tramite->public_token}?pago=pending",
                    'failure' => "{$appBaseUrl}/tramites/{$tramite->public_token}?pago=failure",
                ],
            );

            $tramite->update([
                'preference_id' => $preference->preferenceId,
                'checkout_url' => $preference->checkoutUrl,
            ]);
        }

        return $tramite->fresh(['tipoTramite', 'carrera', 'planEstudio', 'eventos.actor']) ?? $tramite;
    }

    /**
     * @param  array<string, mixed>  $datosActualizados
     */
    public function subsanar(
        TramiteAcademico $tramite,
        Alumno $alumno,
        array $datosActualizados,
        ?string $comentario = null,
    ): TramiteAcademico {
        return DB::transaction(function () use ($tramite, $alumno, $datosActualizados, $comentario): TramiteAcademico {
            /** @var TramiteAcademico $bloqueado */
            $bloqueado = TramiteAcademico::query()
                ->whereKey($tramite->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($bloqueado->estado !== EstadoTramiteAcademico::Observado) {
                throw ValidationException::withMessages([
                    'estado' => ['Solo se pueden subsanar trámites que se encuentren en estado Observado.'],
                ]);
            }

            $estadoAnterior = $bloqueado->estado;
            $nuevosDatos = array_merge((array) $bloqueado->datos_solicitud, $datosActualizados);

            $bloqueado->update([
                'datos_solicitud' => $nuevosDatos,
                'estado' => EstadoTramiteAcademico::EnRevision,
            ]);

            TramiteEvento::query()->create([
                'tramite_id' => $bloqueado->id,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => EstadoTramiteAcademico::EnRevision,
                'comentario' => $comentario ?: 'El estudiante subsanó las observaciones informadas.',
                'actor_id' => $alumno->user_id,
                'created_at' => now(),
            ]);

            return $bloqueado->fresh(['tipoTramite', 'carrera', 'planEstudio', 'eventos.actor']) ?? $bloqueado;
        });
    }

    public function transicionarEstado(
        TramiteAcademico $tramite,
        EstadoTramiteAcademico $nuevoEstado,
        User $actor,
        ?string $observaciones = null,
        ?string $ip = null,
    ): TramiteAcademico {
        if (in_array($nuevoEstado, [EstadoTramiteAcademico::Observado, EstadoTramiteAcademico::Rechazado], true) && blank($observaciones)) {
            throw ValidationException::withMessages([
                'observaciones' => ['Debe indicar el motivo cuando el trámite pasa a Observado o Rechazado.'],
            ]);
        }

        return DB::transaction(function () use ($tramite, $nuevoEstado, $actor, $observaciones, $ip): TramiteAcademico {
            /** @var TramiteAcademico $bloqueado */
            $bloqueado = TramiteAcademico::query()
                ->whereKey($tramite->id)
                ->with(['tipoTramite', 'alumno.user', 'carrera', 'planEstudio'])
                ->lockForUpdate()
                ->firstOrFail();

            $estadoAnterior = $bloqueado->estado instanceof EstadoTramiteAcademico
                ? $bloqueado->estado
                : EstadoTramiteAcademico::from((string) $bloqueado->estado);

            $permitidos = $this->transicionesPermitidas($estadoAnterior);

            if (! in_array($nuevoEstado, $permitidos, true)) {
                throw ValidationException::withMessages([
                    'estado' => ["No se puede pasar un trámite de {$estadoAnterior->label()} a {$nuevoEstado->label()}."],
                ]);
            }

            $archivoRespuestaPath = $bloqueado->archivo_respuesta_path;

            if (
                in_array($nuevoEstado, [EstadoTramiteAcademico::Aprobado, EstadoTramiteAcademico::ListoParaRetirar], true)
                && $archivoRespuestaPath === null
                && in_array($bloqueado->tipoTramite->codigo, self::TIPOS_CON_PDF_GENERADO, true)
            ) {
                $archivoRespuestaPath = $this->generarYGuardarPdf($bloqueado);
            }

            $esTerminalOResuelto = in_array($nuevoEstado, [
                EstadoTramiteAcademico::Aprobado,
                EstadoTramiteAcademico::ListoParaRetirar,
                EstadoTramiteAcademico::Entregado,
                EstadoTramiteAcademico::Rechazado,
            ], true);

            $bloqueado->update([
                'estado' => $nuevoEstado,
                'observaciones_preceptor' => $observaciones ?? $bloqueado->observaciones_preceptor,
                'gestionado_por_id' => $actor->id,
                'archivo_respuesta_path' => $archivoRespuestaPath,
                'resuelto_at' => $esTerminalOResuelto ? ($bloqueado->resuelto_at ?? now()) : $bloqueado->resuelto_at,
            ]);

            TramiteEvento::query()->create([
                'tramite_id' => $bloqueado->id,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $nuevoEstado,
                'comentario' => $observaciones ?: "Estado actualizado a {$nuevoEstado->label()}.",
                'actor_id' => $actor->id,
                'created_at' => now(),
            ]);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'accion' => 'tramite_estado_actualizado',
                'entidad_tipo' => TramiteAcademico::class,
                'entidad_id' => $bloqueado->id,
                'datos_antes' => ['estado' => $estadoAnterior->value],
                'datos_despues' => ['estado' => $nuevoEstado->value],
                'motivo' => $observaciones,
                'ip' => $ip,
                'created_at' => now(),
            ]);

            $bloqueado->alumno?->user?->notify(new EstadoTramiteActualizadoNotification($bloqueado, $observaciones));

            return $bloqueado->fresh(['tipoTramite', 'carrera', 'planEstudio', 'eventos.actor']) ?? $bloqueado;
        });
    }

    /**
     * @param  Collection<int, TramiteAcademico>  $tramites
     */
    public function marcarCargadoEnPlataformaBegu(
        Collection $tramites,
        User $actor,
        ?string $observaciones = null,
        ?string $ip = null,
    ): int {
        $actualizados = 0;

        foreach ($tramites as $tramite) {
            $tramite->loadMissing('tipoTramite');

            if (! in_array($tramite->tipoTramite?->codigo, ['begu', 'begup'], true)) {
                continue;
            }

            if (! in_array($tramite->estado, [EstadoTramiteAcademico::Solicitado, EstadoTramiteAcademico::EnRevision], true)) {
                continue;
            }

            $this->transicionarEstado(
                tramite: $tramite,
                nuevoEstado: EstadoTramiteAcademico::CargadoEnPlataforma,
                actor: $actor,
                observaciones: $observaciones ?: 'Nómina cargada en plataforma de transporte.',
                ip: $ip,
            );

            $actualizados++;
        }

        return $actualizados;
    }

    public function obtenerPdfBytes(TramiteAcademico $tramite): string
    {
        $tramite->loadMissing(['tipoTramite', 'alumno', 'carrera', 'planEstudio']);

        if ($tramite->archivo_respuesta_path !== null && Storage::disk('local')->exists($tramite->archivo_respuesta_path)) {
            $contenido = Storage::disk('local')->get($tramite->archivo_respuesta_path);

            if (is_string($contenido)) {
                return $contenido;
            }
        }

        if (! in_array($tramite->tipoTramite->codigo, self::TIPOS_CON_PDF_GENERADO, true)) {
            throw ValidationException::withMessages([
                'tramite' => ['Este tipo de trámite no emite un comprobante PDF descargable.'],
            ]);
        }

        if (! in_array($tramite->estado, [
            EstadoTramiteAcademico::Aprobado,
            EstadoTramiteAcademico::ListoParaRetirar,
            EstadoTramiteAcademico::Entregado,
        ], true)) {
            throw ValidationException::withMessages([
                'tramite' => ['El documento PDF recién estará disponible cuando el trámite sea aprobado.'],
            ]);
        }

        return $this->renderizarPdfPorTipo($tramite);
    }

    private function generarYGuardarPdf(TramiteAcademico $tramite): string
    {
        $path = "tramites/{$tramite->public_token}.pdf";
        Storage::disk('local')->put($path, $this->renderizarPdfPorTipo($tramite));

        return $path;
    }

    private function renderizarPdfPorTipo(TramiteAcademico $tramite): string
    {
        return match ($tramite->tipoTramite->codigo) {
            'analitico_parcial', 'analitico_completo' => $this->analiticoPdfService->render($tramite->alumno, $tramite->carrera_id),
            'certificado_regular' => $this->constanciaPdfService->renderAlumnoRegular(
                $tramite,
                (int) ($tramite->datos_solicitud['ciclo_lectivo'] ?? now()->year),
            ),
            'titulo_en_tramite' => $this->constanciaPdfService->renderTituloEnTramite(
                $tramite,
                $this->situacionAcademicaService->obtenerParaAlumno($tramite->alumno, $tramite->carrera_id),
            ),
            default => throw ValidationException::withMessages([
                'tramite' => ['Tipo de trámite sin plantilla PDF configurada.'],
            ]),
        };
    }

    /**
     * @return list<EstadoTramiteAcademico>
     */
    public function transicionesPermitidas(EstadoTramiteAcademico $actual): array
    {
        return self::transicionesPara($actual);
    }

    /**
     * @return list<EstadoTramiteAcademico>
     */
    public static function transicionesPara(EstadoTramiteAcademico $actual): array
    {
        return match ($actual) {
            EstadoTramiteAcademico::Solicitado => [
                EstadoTramiteAcademico::EnRevision,
                EstadoTramiteAcademico::Observado,
                EstadoTramiteAcademico::CargadoEnPlataforma,
                EstadoTramiteAcademico::Aprobado,
                EstadoTramiteAcademico::ListoParaRetirar,
                EstadoTramiteAcademico::Rechazado,
            ],
            EstadoTramiteAcademico::PendientePago => [
                EstadoTramiteAcademico::EnRevision,
                EstadoTramiteAcademico::Rechazado,
            ],
            EstadoTramiteAcademico::EnRevision => [
                EstadoTramiteAcademico::Observado,
                EstadoTramiteAcademico::CargadoEnPlataforma,
                EstadoTramiteAcademico::Aprobado,
                EstadoTramiteAcademico::ListoParaRetirar,
                EstadoTramiteAcademico::Rechazado,
            ],
            EstadoTramiteAcademico::Observado => [
                EstadoTramiteAcademico::EnRevision,
                EstadoTramiteAcademico::Aprobado,
                EstadoTramiteAcademico::Rechazado,
            ],
            EstadoTramiteAcademico::CargadoEnPlataforma => [
                EstadoTramiteAcademico::Aprobado,
                EstadoTramiteAcademico::ListoParaRetirar,
                EstadoTramiteAcademico::Entregado,
                EstadoTramiteAcademico::Rechazado,
            ],
            EstadoTramiteAcademico::Aprobado => [
                EstadoTramiteAcademico::ListoParaRetirar,
                EstadoTramiteAcademico::Entregado,
            ],
            EstadoTramiteAcademico::ListoParaRetirar => [
                EstadoTramiteAcademico::Entregado,
            ],
            EstadoTramiteAcademico::Entregado, EstadoTramiteAcademico::Rechazado => [],
        };
    }

    /**
     * @param  array<string, mixed>  $datosSolicitud
     * @return array<string, mixed>
     */
    private function armarSnapshotSolicitud(
        Alumno $alumno,
        Carrera $carrera,
        array $datosSolicitud,
        int $cicloLectivo,
    ): array {
        return array_merge($datosSolicitud, [
            'dni' => $alumno->dni,
            'apellido' => $alumno->apellido,
            'nombre' => $alumno->nombre,
            'email' => $alumno->email,
            'telefono' => $alumno->telefono,
            'domicilio' => $datosSolicitud['domicilio'] ?? $alumno->domicilio,
            'localidad' => $datosSolicitud['localidad'] ?? $alumno->localidad?->nombre,
            'carrera' => $carrera->nombre,
            'ciclo_lectivo' => $cicloLectivo,
        ]);
    }
}
