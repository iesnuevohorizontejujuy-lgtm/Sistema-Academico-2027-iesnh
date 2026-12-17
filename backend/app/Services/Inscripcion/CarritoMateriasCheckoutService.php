<?php

namespace App\Services\Inscripcion;

use App\Actions\Inscripcion\MaterializarCursadasOrdenAction;
use App\Models\Alumno;
use App\Models\AlumnoCurso;
use App\Models\AuditLog;
use App\Models\Clase;
use App\Models\ConfiguracionAcademica;
use App\Models\OrdenInscripcionMateria;
use App\Models\OrdenInscripcionMateriaItem;
use App\Models\PeriodoInscripcionMateria;
use App\Models\User;
use App\Services\Pagos\MercadoPagoCheckoutService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CarritoMateriasCheckoutService
{
    public function __construct(
        private readonly InscripcionMateriaService $inscripcionMateriaService,
        private readonly MercadoPagoCheckoutService $mercadoPagoCheckoutService,
        private readonly MaterializarCursadasOrdenAction $materializarCursadasAction,
    ) {}

    /**
     * @param  list<array{materia_id: int, clase_id: int}>  $items
     * @return array<string, mixed>
     */
    public function checkout(Alumno $alumno, int $carreraId, array $items): array
    {
        return DB::transaction(function () use ($alumno, $carreraId, $items): array {
            /** @var Alumno $alumnoLocked */
            $alumnoLocked = Alumno::query()
                ->whereKey($alumno->id)
                ->lockForUpdate()
                ->firstOrFail();

            $disponibilidad = $this->inscripcionMateriaService->materiasDisponibles($alumnoLocked, $carreraId);

            if (! $disponibilidad['habilitado'] || $disponibilidad['periodo'] === null || $disponibilidad['carrera'] === null) {
                throw ValidationException::withMessages([
                    'carrera_id' => [$disponibilidad['motivo_bloqueo'] ?? 'No habilitado para inscribirse en este período.'],
                ]);
            }

            /** @var PeriodoInscripcionMateria $periodo */
            $periodo = PeriodoInscripcionMateria::query()->findOrFail($disponibilidad['periodo']['id']);
            $materiasIndex = collect($disponibilidad['materias'])->keyBy('materia_id');

            $itemsNormalizados = [];
            $clasesIds = [];

            foreach ($items as $item) {
                $materiaId = (int) $item['materia_id'];
                $claseId = (int) $item['clase_id'];

                if (! $materiasIndex->has($materiaId)) {
                    throw ValidationException::withMessages([
                        'items' => ["La materia #{$materiaId} no está habilitada para su inscripción."],
                    ]);
                }

                $materiaData = $materiasIndex->get($materiaId);
                $clasesDisponibles = collect($materiaData['clases_disponibles'])->keyBy('clase_id');

                if (! $clasesDisponibles->has($claseId)) {
                    throw ValidationException::withMessages([
                        'items' => ["La comisión #{$claseId} no corresponde a la materia [{$materiaData['nombre']}] o no tiene cupo."],
                    ]);
                }

                $itemsNormalizados[] = [
                    'materia_id' => $materiaId,
                    'clase_id' => $claseId,
                    'es_recursada' => (bool) $materiaData['es_recursada'],
                    'tipo_inscripcion' => (string) $materiaData['tipo_inscripcion'],
                    'en_orden_pendiente' => ! empty($materiaData['en_orden_pendiente']),
                    'nombre' => (string) $materiaData['nombre'],
                ];
                $clasesIds[] = $claseId;
            }

            usort($itemsNormalizados, static fn (array $a, array $b): int => $a['materia_id'] <=> $b['materia_id']);

            $clasesSeleccionadas = Clase::query()
                ->whereIn('id', $clasesIds)
                ->with(['materia', 'horarios'])
                ->get();

            $choques = $this->inscripcionMateriaService->detectarChoquesHorarios($clasesSeleccionadas);
            $bloquearChoque = (bool) ConfiguracionAcademica::obtener('bloquear_choque_horario_materias', false);

            if ($bloquearChoque && $choques !== []) {
                throw ValidationException::withMessages([
                    'items' => ['Existe superposición horaria entre las comisiones seleccionadas.'],
                ]);
            }

            $fingerprintPayload = [
                'alumno_id' => $alumnoLocked->id,
                'periodo_id' => $periodo->id,
                'carrera_id' => $carreraId,
                'items' => array_map(
                    static fn (array $it): array => ['materia_id' => $it['materia_id'], 'clase_id' => $it['clase_id']],
                    $itemsNormalizados,
                ),
            ];
            $fingerprint = hash('sha256', (string) json_encode($fingerprintPayload));

            $ordenReutilizable = OrdenInscripcionMateria::query()
                ->whereBelongsTo($alumnoLocked)
                ->where('periodo_inscripcion_id', $periodo->id)
                ->where('request_fingerprint', $fingerprint)
                ->whereIn('status', ['payment_pending', 'pending', 'in_process'])
                ->whereNotNull('checkout_url')
                ->latest('id')
                ->first();

            if ($ordenReutilizable !== null) {
                return [
                    'status' => $ordenReutilizable->status,
                    'already_paid' => false,
                    'exenta_pago' => false,
                    'public_token' => $ordenReutilizable->public_token,
                    'monto' => (float) $ordenReutilizable->monto,
                    'checkout_url' => $ordenReutilizable->checkout_url,
                    'choques_horarios' => $choques,
                    'orden' => $ordenReutilizable->load('items.materia', 'items.clase.curso'),
                ];
            }

            foreach ($itemsNormalizados as $itemNormalizado) {
                if ($itemNormalizado['en_orden_pendiente']) {
                    throw ValidationException::withMessages([
                        'items' => ["La materia [{$itemNormalizado['nombre']}] ya posee una orden de pago pendiente."],
                    ]);
                }
            }

            $origenExencion = $this->resolverOrigenExencion($alumnoLocked, $carreraId, $periodo);
            $currencyId = strtoupper((string) config('services.mercadopago.currency_id', 'ARS'));

            if ($origenExencion !== null) {
                $orden = OrdenInscripcionMateria::query()->create([
                    'alumno_id' => $alumnoLocked->id,
                    'carrera_id' => $carreraId,
                    'plan_estudio_id' => (int) $disponibilidad['carrera']['plan_estudio_id'],
                    'periodo_inscripcion_id' => $periodo->id,
                    'ciclo_lectivo' => $periodo->ciclo_lectivo,
                    'monto' => 0,
                    'currency_id' => $currencyId,
                    'status' => 'approved',
                    'exenta_pago' => true,
                    'origen_exencion' => $origenExencion,
                    'request_fingerprint' => $fingerprint,
                    'paid_at' => now(),
                ]);

                $this->crearItemsOrden($orden, $itemsNormalizados);
                $this->materializarCursadasAction->handle($orden);

                return [
                    'status' => 'approved',
                    'already_paid' => true,
                    'exenta_pago' => true,
                    'origen_exencion' => $origenExencion,
                    'public_token' => $orden->public_token,
                    'monto' => 0.0,
                    'checkout_url' => null,
                    'choques_horarios' => $choques,
                    'orden' => $orden->load('items.materia', 'items.clase.curso'),
                ];
            }

            $monto = $periodo->modo_cobro === 'por_materia'
                ? round((float) $periodo->monto * count($itemsNormalizados), 2)
                : round((float) $periodo->monto, 2);

            $orden = OrdenInscripcionMateria::query()->create([
                'alumno_id' => $alumnoLocked->id,
                'carrera_id' => $carreraId,
                'plan_estudio_id' => (int) $disponibilidad['carrera']['plan_estudio_id'],
                'periodo_inscripcion_id' => $periodo->id,
                'ciclo_lectivo' => $periodo->ciclo_lectivo,
                'monto' => $monto,
                'currency_id' => $currencyId,
                'status' => 'payment_pending',
                'exenta_pago' => false,
                'request_fingerprint' => $fingerprint,
            ]);

            $this->crearItemsOrden($orden, $itemsNormalizados);

            if ($monto <= 0) {
                $orden->update([
                    'status' => 'approved',
                    'exenta_pago' => true,
                    'origen_exencion' => 'arancel_cero',
                    'paid_at' => now(),
                ]);
                $this->materializarCursadasAction->handle($orden);

                return [
                    'status' => 'approved',
                    'already_paid' => true,
                    'exenta_pago' => true,
                    'origen_exencion' => 'arancel_cero',
                    'public_token' => $orden->public_token,
                    'monto' => 0.0,
                    'checkout_url' => null,
                    'choques_horarios' => $choques,
                    'orden' => $orden->load('items.materia', 'items.clase.curso'),
                ];
            }

            $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
            $backUrls = [
                'success' => "{$frontendUrl}/sga/materias?pago=success&orden={$orden->public_token}",
                'pending' => "{$frontendUrl}/sga/materias?pago=pending&orden={$orden->public_token}",
                'failure' => "{$frontendUrl}/sga/materias?pago=failure&orden={$orden->public_token}",
            ];

            $payerEmail = $alumnoLocked->email ?: "{$alumnoLocked->dni}@alumnos.iesnh.local";
            $payerName = trim("{$alumnoLocked->apellido}, {$alumnoLocked->nombre}");
            $cantidad = count($itemsNormalizados);

            $preferencia = $this->mercadoPagoCheckoutService->createPreference(
                externalReference: "orden_materia_{$orden->public_token}",
                title: "Inscripción a Materias {$periodo->ciclo_lectivo} ({$cantidad})",
                description: "{$periodo->nombre} - {$disponibilidad['carrera']['nombre']}",
                amount: $monto,
                payerEmail: $payerEmail,
                payerName: $payerName,
                backUrls: $backUrls,
                currencyId: $currencyId,
            );

            $orden->update([
                'preference_id' => $preferencia->preferenceId,
                'checkout_url' => $preferencia->checkoutUrl,
                'status' => 'pending',
            ]);

            return [
                'status' => 'pending',
                'already_paid' => false,
                'exenta_pago' => false,
                'public_token' => $orden->public_token,
                'monto' => $monto,
                'checkout_url' => $preferencia->checkoutUrl,
                'choques_horarios' => $choques,
                'orden' => $orden->load('items.materia', 'items.clase.curso'),
            ];
        });
    }

    /**
     * @param  list<array{materia_id: int, clase_id: int, es_recursada?: bool, tipo_inscripcion?: string}>  $items
     */
    public function altaAdministrativa(
        Alumno $alumno,
        int $carreraId,
        PeriodoInscripcionMateria $periodo,
        array $items,
        User $actor,
        string $motivo,
    ): OrdenInscripcionMateria {
        return DB::transaction(function () use ($alumno, $carreraId, $periodo, $items, $actor, $motivo): OrdenInscripcionMateria {
            $alumnoCarrera = $this->inscripcionMateriaService->resolverAlumnoCarrera($alumno, $carreraId);

            if ($alumnoCarrera === null || $alumnoCarrera->plan_estudio_id === null) {
                throw ValidationException::withMessages([
                    'carrera_id' => ['El alumno no posee plan de estudios activo en la carrera seleccionada.'],
                ]);
            }

            $orden = OrdenInscripcionMateria::query()->create([
                'alumno_id' => $alumno->id,
                'carrera_id' => $carreraId,
                'plan_estudio_id' => $alumnoCarrera->plan_estudio_id,
                'periodo_inscripcion_id' => $periodo->id,
                'ciclo_lectivo' => $periodo->ciclo_lectivo,
                'monto' => 0,
                'currency_id' => strtoupper((string) config('services.mercadopago.currency_id', 'ARS')),
                'status' => 'approved',
                'exenta_pago' => true,
                'origen_exencion' => 'alta_administrativa',
                'paid_at' => now(),
                'alta_administrativa_por_id' => $actor->id,
                'motivo_alta_administrativa' => $motivo,
            ]);

            $itemsNormalizados = array_map(static fn (array $item): array => [
                'materia_id' => (int) $item['materia_id'],
                'clase_id' => (int) $item['clase_id'],
                'es_recursada' => (bool) ($item['es_recursada'] ?? false),
                'tipo_inscripcion' => (string) ($item['tipo_inscripcion'] ?? 'cursada'),
            ], $items);

            $this->crearItemsOrden($orden, $itemsNormalizados);
            $this->materializarCursadasAction->handle($orden);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'accion' => 'alta_administrativa_inscripcion_materias',
                'entidad_tipo' => OrdenInscripcionMateria::class,
                'entidad_id' => $orden->id,
                'datos_despues' => [
                    'alumno_id' => $alumno->id,
                    'carrera_id' => $carreraId,
                    'periodo_inscripcion_id' => $periodo->id,
                    'items' => $itemsNormalizados,
                ],
                'motivo' => $motivo,
                'created_at' => now(),
            ]);

            return $orden->load('items.materia', 'items.clase.curso');
        });
    }

    private function resolverOrigenExencion(Alumno $alumno, int $carreraId, PeriodoInscripcionMateria $periodo): ?string
    {
        if ($periodo->modo_cobro === 'fijo_periodo') {
            $yaPagoPeriodo = OrdenInscripcionMateria::query()
                ->whereBelongsTo($alumno)
                ->where('periodo_inscripcion_id', $periodo->id)
                ->where('status', 'approved')
                ->exists();

            if ($yaPagoPeriodo) {
                return 'periodo_ya_abonado';
            }
        }

        if ($periodo->exime_si_matricula_externa) {
            $tieneMatriculaOdij = AlumnoCurso::query()
                ->whereBelongsTo($alumno)
                ->where('ciclo_lectivo', $periodo->ciclo_lectivo)
                ->where('matricula_pagada', true)
                ->whereHas('curso', fn ($query) => $query->where('carrera_id', $carreraId))
                ->exists();

            if ($tieneMatriculaOdij) {
                return 'matricula_odij_pagada';
            }
        }

        return null;
    }

    /**
     * @param  list<array{materia_id: int, clase_id: int, es_recursada: bool, tipo_inscripcion: string}>  $items
     */
    private function crearItemsOrden(OrdenInscripcionMateria $orden, array $items): void
    {
        foreach ($items as $item) {
            OrdenInscripcionMateriaItem::query()->create([
                'orden_id' => $orden->id,
                'materia_id' => $item['materia_id'],
                'clase_id' => $item['clase_id'],
                'es_recursada' => $item['es_recursada'],
                'tipo_inscripcion' => $item['tipo_inscripcion'],
            ]);
        }
    }
}
