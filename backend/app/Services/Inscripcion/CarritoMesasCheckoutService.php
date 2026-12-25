<?php

namespace App\Services\Inscripcion;

use App\Actions\Mesas\MaterializarInscripcionesMesaAction;
use App\Enums\LlamadoExamen;
use App\Models\Alumno;
use App\Models\AuditLog;
use App\Models\ConvocatoriaExamen;
use App\Models\FichaPermisoExamen;
use App\Models\FichaPermisoExamenItem;
use App\Models\MesaExamen;
use App\Models\User;
use App\Services\Pagos\MercadoPagoCheckoutService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CarritoMesasCheckoutService
{
    public function __construct(
        private readonly InscripcionMesaService $inscripcionMesaService,
        private readonly MercadoPagoCheckoutService $mercadoPagoCheckoutService,
        private readonly MaterializarInscripcionesMesaAction $materializarInscripcionesAction,
    ) {}

    /**
     * @param  list<int>  $mesaExamenIds
     * @return array<string, mixed>
     */
    public function checkout(Alumno $alumno, int $carreraId, array $mesaExamenIds): array
    {
        return DB::transaction(function () use ($alumno, $carreraId, $mesaExamenIds): array {
            /** @var Alumno $alumnoLocked */
            $alumnoLocked = Alumno::query()
                ->whereKey($alumno->id)
                ->lockForUpdate()
                ->firstOrFail();

            $disponibilidad = $this->inscripcionMesaService->mesasDisponibles($alumnoLocked, $carreraId);

            if (! $disponibilidad['habilitado'] || $disponibilidad['convocatoria'] === null || $disponibilidad['carrera'] === null) {
                throw ValidationException::withMessages([
                    'carrera_id' => [$disponibilidad['motivo_bloqueo'] ?? 'No habilitado para inscribirse a mesas.'],
                ]);
            }

            /** @var ConvocatoriaExamen $convocatoria */
            $convocatoria = ConvocatoriaExamen::query()->findOrFail($disponibilidad['convocatoria']['id']);
            $idsOrdenados = array_values(array_unique(array_map('intval', $mesaExamenIds)));
            sort($idsOrdenados);

            $fingerprint = hash('sha256', (string) json_encode([
                'alumno_id' => $alumnoLocked->id,
                'convocatoria_id' => $convocatoria->id,
                'carrera_id' => $carreraId,
                'mesa_examen_ids' => $idsOrdenados,
            ]));

            $fichaExistente = FichaPermisoExamen::query()
                ->whereBelongsTo($alumnoLocked)
                ->where('convocatoria_id', $convocatoria->id)
                ->where('request_fingerprint', $fingerprint)
                ->whereIn('status', ['payment_pending', 'pending', 'in_process', 'approved'])
                ->latest('id')
                ->first();

            if ($fichaExistente !== null) {
                if ($fichaExistente->status === 'approved') {
                    return [
                        'status' => 'approved',
                        'already_paid' => true,
                        'public_token' => $fichaExistente->public_token,
                        'monto' => (float) $fichaExistente->monto,
                        'checkout_url' => null,
                        'ficha' => $fichaExistente->load('items.materia', 'items.mesaExamen'),
                    ];
                }

                if ($fichaExistente->checkout_url !== null) {
                    return [
                        'status' => $fichaExistente->status,
                        'already_paid' => false,
                        'public_token' => $fichaExistente->public_token,
                        'monto' => (float) $fichaExistente->monto,
                        'checkout_url' => $fichaExistente->checkout_url,
                        'ficha' => $fichaExistente->load('items.materia', 'items.mesaExamen'),
                    ];
                }
            }

            $yaInscriptasEnConvocatoria = (int) ($disponibilidad['convocatoria']['inscriptas_en_convocatoria'] ?? 0);

            if (count($idsOrdenados) > $convocatoria->max_materias_por_ficha || ($yaInscriptasEnConvocatoria + count($idsOrdenados)) > $convocatoria->max_materias_por_ficha) {
                $disponibleRestante = max(0, $convocatoria->max_materias_por_ficha - $yaInscriptasEnConvocatoria);

                throw ValidationException::withMessages([
                    'mesa_examen_ids' => ["El máximo permitido en esta convocatoria es {$convocatoria->max_materias_por_ficha} materias (podés sumar hasta {$disponibleRestante} más)."],
                ]);
            }

            $mesasHabilitadas = [];

            foreach ($disponibilidad['materias'] as $materiaData) {
                foreach ($materiaData['mesas'] as $mesaData) {
                    $mesasHabilitadas[(int) $mesaData['mesa_examen_id']] = [
                        'materia_id' => (int) $materiaData['materia_id'],
                        'materia_nombre' => (string) $materiaData['nombre'],
                        'condicion' => (string) $materiaData['condicion'],
                        'cursada_id' => $materiaData['cursada_id'] !== null ? (int) $materiaData['cursada_id'] : null,
                        'mesa_examen_id' => (int) $mesaData['mesa_examen_id'],
                        'fecha_examen' => (string) $mesaData['fecha'],
                        'llamado' => (string) $mesaData['llamado'],
                        'llamado_label' => (string) $mesaData['llamado_label'],
                        'turno' => (string) ($mesaData['turno'] ?? 'General'),
                    ];
                }
            }

            $itemsSeleccionados = [];

            foreach ($idsOrdenados as $mesaId) {
                if (! isset($mesasHabilitadas[$mesaId])) {
                    throw ValidationException::withMessages([
                        'mesa_examen_ids' => ["La mesa #{$mesaId} no está habilitada o ya posee inscripción/permiso vigente."],
                    ]);
                }

                $itemsSeleccionados[] = $mesasHabilitadas[$mesaId];
            }

            if (! $convocatoria->permite_multiples_llamados_misma_materia) {
                $materiasSeleccionadas = array_column($itemsSeleccionados, 'materia_id');

                if (count($materiasSeleccionadas) !== count(array_unique($materiasSeleccionadas))) {
                    throw ValidationException::withMessages([
                        'mesa_examen_ids' => ['Esta convocatoria no permite inscribirse a más de un llamado de la misma materia.'],
                    ]);
                }

                $yaInscriptaEnOtroLlamado = FichaPermisoExamenItem::query()
                    ->whereIn('materia_id', $materiasSeleccionadas)
                    ->whereHas('ficha', function ($query) use ($alumnoLocked, $convocatoria): void {
                        $query->whereBelongsTo($alumnoLocked)
                            ->where('convocatoria_id', $convocatoria->id)
                            ->whereIn('status', ['payment_pending', 'pending', 'in_process', 'approved']);
                    })
                    ->exists();

                if ($yaInscriptaEnOtroLlamado) {
                    throw ValidationException::withMessages([
                        'mesa_examen_ids' => ['Ya posees una inscripción o permiso activo para esa materia en esta convocatoria.'],
                    ]);
                }
            }

            $llamadosUnicos = array_values(array_unique(array_column($itemsSeleccionados, 'llamado_label')));
            $llamadoGeneral = count($llamadosUnicos) === 1 ? $llamadosUnicos[0] : null;
            $turnosUnicos = array_values(array_unique(array_filter(array_column($itemsSeleccionados, 'turno'))));
            $turnoGeneral = count($turnosUnicos) === 1 ? $turnosUnicos[0] : 'General';

            $monto = $convocatoria->modo_cobro === 'por_mesa'
                ? round((float) $convocatoria->monto * count($itemsSeleccionados), 2)
                : round((float) $convocatoria->monto, 2);

            $currencyId = strtoupper((string) config('services.mercadopago.currency_id', 'ARS'));

            $ficha = FichaPermisoExamen::query()->create([
                'alumno_id' => $alumnoLocked->id,
                'carrera_id' => $carreraId,
                'plan_estudio_id' => (int) $disponibilidad['carrera']['plan_estudio_id'],
                'convocatoria_id' => $convocatoria->id,
                'turno' => $turnoGeneral,
                'llamado' => $llamadoGeneral,
                'apellido' => $alumnoLocked->apellido,
                'nombres' => $alumnoLocked->nombre,
                'dni' => $alumnoLocked->dni,
                'telefono' => $alumnoLocked->telefono,
                'fecha' => now()->toDateString(),
                'materias' => array_map(static fn (array $item): array => [
                    'mesa_examen_id' => $item['mesa_examen_id'],
                    'materia_id' => $item['materia_id'],
                    'materia' => $item['materia_nombre'],
                    'condicion' => $item['condicion'],
                    'llamado' => $item['llamado_label'],
                    'fecha' => $item['fecha_examen'],
                ], $itemsSeleccionados),
                'monto' => $monto,
                'currency_id' => $currencyId,
                'status' => 'payment_pending',
                'request_fingerprint' => $fingerprint,
            ]);

            foreach ($itemsSeleccionados as $item) {
                FichaPermisoExamenItem::query()->create([
                    'ficha_id' => $ficha->id,
                    'mesa_examen_id' => $item['mesa_examen_id'],
                    'materia_id' => $item['materia_id'],
                    'cursada_id' => $item['cursada_id'],
                    'condicion' => $item['condicion'],
                    'llamado' => $item['llamado_label'],
                    'fecha_examen' => $item['fecha_examen'],
                ]);
            }

            if ($monto <= 0) {
                $ficha->update([
                    'status' => 'approved',
                    'paid_at' => now(),
                ]);
                $this->materializarInscripcionesAction->handle($ficha);

                return [
                    'status' => 'approved',
                    'already_paid' => true,
                    'public_token' => $ficha->public_token,
                    'monto' => 0.0,
                    'checkout_url' => null,
                    'ficha' => $ficha->load('items.materia', 'items.mesaExamen'),
                ];
            }

            $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
            $backUrls = [
                'success' => "{$frontendUrl}/sga/mesas?payment=success&permit={$ficha->public_token}&vista=inscripciones",
                'pending' => "{$frontendUrl}/sga/mesas?payment=pending&permit={$ficha->public_token}&vista=inscripciones",
                'failure' => "{$frontendUrl}/sga/mesas?payment=failure&permit={$ficha->public_token}&vista=inscripciones",
            ];

            $payerEmail = $alumnoLocked->email ?: "{$alumnoLocked->dni}@alumnos.iesnh.local";
            $payerName = trim("{$alumnoLocked->apellido}, {$alumnoLocked->nombre}");
            $cantidad = count($itemsSeleccionados);

            $preferencia = $this->mercadoPagoCheckoutService->createPreference(
                externalReference: "permiso_{$ficha->public_token}",
                title: "Permiso de Examen ({$cantidad} mesas)",
                description: "{$convocatoria->nombre} - {$disponibilidad['carrera']['nombre']}",
                amount: $monto,
                payerEmail: $payerEmail,
                payerName: $payerName,
                backUrls: $backUrls,
                currencyId: $currencyId,
            );

            $ficha->update([
                'preference_id' => $preferencia->preferenceId,
                'checkout_url' => $preferencia->checkoutUrl,
                'status' => 'pending',
            ]);

            return [
                'status' => 'pending',
                'already_paid' => false,
                'public_token' => $ficha->public_token,
                'monto' => $monto,
                'checkout_url' => $preferencia->checkoutUrl,
                'ficha' => $ficha->load('items.materia', 'items.mesaExamen'),
            ];
        });
    }

    /**
     * @param  list<int>  $mesaExamenIds
     */
    public function altaAdministrativa(
        Alumno $alumno,
        int $carreraId,
        ConvocatoriaExamen $convocatoria,
        array $mesaExamenIds,
        User $actor,
        string $motivo,
        string $condicion = 'regular',
    ): FichaPermisoExamen {
        return DB::transaction(function () use ($alumno, $carreraId, $convocatoria, $mesaExamenIds, $actor, $motivo, $condicion): FichaPermisoExamen {
            $alumnoCarrera = $this->inscripcionMesaService->resolverAlumnoCarrera($alumno, $carreraId);

            if ($alumnoCarrera === null || $alumnoCarrera->plan_estudio_id === null) {
                throw ValidationException::withMessages([
                    'carrera_id' => ['El alumno no posee plan de estudios activo en la carrera seleccionada.'],
                ]);
            }

            $mesas = MesaExamen::query()
                ->where('convocatoria_id', $convocatoria->id)
                ->whereIn('id', $mesaExamenIds)
                ->with('materia')
                ->get();

            if ($mesas->isEmpty()) {
                throw ValidationException::withMessages([
                    'mesa_examen_ids' => ['Debe seleccionar al menos una mesa válida de la convocatoria.'],
                ]);
            }

            $ficha = FichaPermisoExamen::query()->create([
                'alumno_id' => $alumno->id,
                'carrera_id' => $carreraId,
                'plan_estudio_id' => $alumnoCarrera->plan_estudio_id,
                'convocatoria_id' => $convocatoria->id,
                'turno' => 'General',
                'llamado' => null,
                'apellido' => $alumno->apellido,
                'nombres' => $alumno->nombre,
                'dni' => $alumno->dni,
                'telefono' => $alumno->telefono,
                'fecha' => now()->toDateString(),
                'materias' => $mesas->map(static function (MesaExamen $mesa) use ($condicion): array {
                    $llamado = $mesa->llamado instanceof LlamadoExamen
                        ? $mesa->llamado->label()
                        : LlamadoExamen::from((string) $mesa->llamado)->label();

                    return [
                        'mesa_examen_id' => $mesa->id,
                        'materia_id' => $mesa->materia_id,
                        'materia' => $mesa->materia->nombre,
                        'condicion' => $condicion,
                        'llamado' => $llamado,
                        'fecha' => $mesa->fecha->toDateString(),
                    ];
                })->values()->all(),
                'monto' => 0,
                'currency_id' => strtoupper((string) config('services.mercadopago.currency_id', 'ARS')),
                'status' => 'approved',
                'paid_at' => now(),
                'alta_administrativa_por_id' => $actor->id,
                'motivo_alta_administrativa' => $motivo,
                'alta_administrativa_at' => now(),
            ]);

            foreach ($mesas as $mesa) {
                $llamado = $mesa->llamado instanceof LlamadoExamen
                    ? $mesa->llamado->label()
                    : LlamadoExamen::from((string) $mesa->llamado)->label();

                FichaPermisoExamenItem::query()->create([
                    'ficha_id' => $ficha->id,
                    'mesa_examen_id' => $mesa->id,
                    'materia_id' => $mesa->materia_id,
                    'condicion' => $condicion,
                    'llamado' => $llamado,
                    'fecha_examen' => $mesa->fecha->toDateString(),
                ]);
            }

            $this->materializarInscripcionesAction->handle($ficha);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'accion' => 'alta_administrativa_permiso_examen',
                'entidad_tipo' => FichaPermisoExamen::class,
                'entidad_id' => $ficha->id,
                'datos_despues' => [
                    'alumno_id' => $alumno->id,
                    'carrera_id' => $carreraId,
                    'mesa_examen_ids' => $mesas->pluck('id')->all(),
                ],
                'motivo' => $motivo,
                'created_at' => now(),
            ]);

            return $ficha->load('items.materia', 'items.mesaExamen');
        });
    }
}
