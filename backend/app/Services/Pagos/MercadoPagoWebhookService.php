<?php

namespace App\Services\Pagos;

use App\Actions\Inscripcion\MaterializarCursadasOrdenAction;
use App\Actions\Mesas\MaterializarInscripcionesMesaAction;
use App\Contracts\Pagos\MercadoPagoGateway;
use App\Enums\EstadoTramiteAcademico;
use App\Exceptions\MercadoPagoWebhookConfigException;
use App\Exceptions\MercadoPagoWebhookSignatureException;
use App\Models\FichaPermisoExamen;
use App\Models\OrdenInscripcionMateria;
use App\Models\TramiteAcademico;
use App\Models\TramiteEvento;
use App\Notifications\EstadoTramiteActualizadoNotification;
use App\Services\Pagos\Dto\VerifiedPaymentData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MercadoPagoWebhookService
{
    public function __construct(
        private readonly MercadoPagoGateway $gateway,
        private readonly MaterializarCursadasOrdenAction $materializarCursadasAction,
        private readonly MaterializarInscripcionesMesaAction $materializarInscripcionesMesaAction,
    ) {}

    public function verifySignature(Request $request, ?string $dataId): void
    {
        $secret = (string) config('services.mercadopago.webhook_secret');

        if ($secret === '') {
            throw new MercadoPagoWebhookConfigException('MERCADOPAGO_WEBHOOK_SECRET no configurado.');
        }

        $signatureHeader = (string) $request->header('x-signature', '');
        $requestId = (string) $request->header('x-request-id', '');

        if ($signatureHeader === '' || $requestId === '' || $dataId === null || $dataId === '') {
            throw new MercadoPagoWebhookSignatureException('Cabeceras o identificador de firma HMAC faltantes.');
        }

        $parts = [];

        foreach (explode(',', $signatureHeader) as $segment) {
            if (! str_contains($segment, '=')) {
                continue;
            }

            [$key, $value] = explode('=', trim($segment), 2);
            $parts[trim($key)] = trim($value);
        }

        $ts = $parts['ts'] ?? null;
        $v1 = $parts['v1'] ?? null;

        if ($ts === null || $v1 === null || ! ctype_digit((string) $ts)) {
            throw new MercadoPagoWebhookSignatureException('Formato de cabecera x-signature inválido.');
        }

        $tolerance = (int) config('services.mercadopago.webhook_tolerance_seconds', 300);

        if ($tolerance > 0 && abs(now()->timestamp - (int) $ts) > $tolerance) {
            throw new MercadoPagoWebhookSignatureException('Firma HMAC expirada fuera de tolerancia.');
        }

        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts};";
        $expectedHash = hash_hmac('sha256', $manifest, $secret);

        if (! hash_equals($expectedHash, (string) $v1)) {
            throw new MercadoPagoWebhookSignatureException('Firma HMAC inválida.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function processPaymentNotification(string $paymentId): array
    {
        $payment = $this->gateway->getPayment($paymentId);

        if (str_starts_with($payment->externalReference, 'orden_materia_')) {
            $publicToken = substr($payment->externalReference, strlen('orden_materia_'));

            return $this->procesarEntidadPagable(
                modelClass: OrdenInscripcionMateria::class,
                keyResultId: 'orden_id',
                publicToken: $publicToken,
                payment: $payment,
                onApproved: fn (OrdenInscripcionMateria $orden) => $this->materializarCursadasAction->handle($orden),
            );
        }

        if (str_starts_with($payment->externalReference, 'permiso_')) {
            $publicToken = substr($payment->externalReference, strlen('permiso_'));

            return $this->procesarEntidadPagable(
                modelClass: FichaPermisoExamen::class,
                keyResultId: 'ficha_id',
                publicToken: $publicToken,
                payment: $payment,
                onApproved: fn (FichaPermisoExamen $ficha) => $this->materializarInscripcionesMesaAction->handle($ficha),
            );
        }

        if (str_starts_with($payment->externalReference, 'tramite_')) {
            $publicToken = substr($payment->externalReference, strlen('tramite_'));

            return $this->procesarTramite($publicToken, $payment);
        }

        return [
            'status' => 'unhandled_reference',
            'external_reference' => $payment->externalReference,
        ];
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  callable(TModel): void  $onApproved
     * @return array<string, mixed>
     */
    private function procesarEntidadPagable(
        string $modelClass,
        string $keyResultId,
        string $publicToken,
        VerifiedPaymentData $payment,
        callable $onApproved,
    ): array {
        return DB::transaction(function () use ($modelClass, $keyResultId, $publicToken, $payment, $onApproved): array {
            /** @var OrdenInscripcionMateria|FichaPermisoExamen|null $entidad */
            $entidad = $modelClass::query()
                ->where('public_token', $publicToken)
                ->with('items')
                ->lockForUpdate()
                ->first();

            if ($entidad === null) {
                return ['status' => 'not_found'];
            }

            if ($entidad->status === 'approved') {
                if ($entidad->payment_id !== null && $entidad->payment_id !== $payment->paymentId) {
                    Log::warning('Segundo pago detectado sobre entidad ya aprobada.', [
                        'entidad_tipo' => $modelClass,
                        'entidad_id' => $entidad->id,
                        'payment_id_existente' => $entidad->payment_id,
                        'payment_id_nuevo' => $payment->paymentId,
                    ]);
                }

                return [
                    'status' => 'already_approved',
                    $keyResultId => $entidad->id,
                ];
            }

            $montoCoincide = abs($payment->transactionAmount - (float) $entidad->monto) < 0.01;
            $monedaCoincide = strtoupper($payment->currencyId) === strtoupper((string) $entidad->currency_id);

            if (! $montoCoincide || ! $monedaCoincide) {
                $entidad->update([
                    'status' => 'payment_mismatch',
                    'payment_id' => $payment->paymentId,
                    'payment_status_detail' => $payment->statusDetail,
                    'last_webhook_at' => now(),
                ]);

                return [
                    'status' => 'payment_mismatch',
                    $keyResultId => $entidad->id,
                ];
            }

            if ($payment->status === 'approved') {
                $entidad->update([
                    'status' => 'approved',
                    'payment_id' => $payment->paymentId,
                    'payment_status_detail' => $payment->statusDetail,
                    'paid_at' => now(),
                    'last_webhook_at' => now(),
                ]);

                $onApproved($entidad);

                return [
                    'status' => 'approved',
                    $keyResultId => $entidad->id,
                ];
            }

            $mappedStatus = match ($payment->status) {
                'pending' => 'pending',
                'in_process' => 'in_process',
                'rejected' => 'rejected',
                'cancelled' => 'cancelled',
                default => 'payment_error',
            };

            $entidad->update([
                'status' => $mappedStatus,
                'payment_id' => $payment->paymentId,
                'payment_status_detail' => $payment->statusDetail,
                'last_webhook_at' => now(),
            ]);

            return [
                'status' => $mappedStatus,
                $keyResultId => $entidad->id,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function procesarTramite(string $publicToken, VerifiedPaymentData $payment): array
    {
        return DB::transaction(function () use ($publicToken, $payment): array {
            /** @var TramiteAcademico|null $tramite */
            $tramite = TramiteAcademico::query()
                ->where('public_token', $publicToken)
                ->with(['alumno.user', 'tipoTramite'])
                ->lockForUpdate()
                ->first();

            if ($tramite === null) {
                return ['status' => 'not_found'];
            }

            if ($tramite->pago_status === 'approved') {
                return [
                    'status' => 'already_approved',
                    'tramite_id' => $tramite->id,
                ];
            }

            $monedaEsperada = strtoupper((string) config('services.mercadopago.currency_id', 'ARS'));
            $montoCoincide = abs($payment->transactionAmount - (float) $tramite->monto) < 0.01;
            $monedaCoincide = strtoupper($payment->currencyId) === $monedaEsperada;

            if (! $montoCoincide || ! $monedaCoincide) {
                $tramite->update([
                    'pago_status' => 'payment_mismatch',
                    'payment_id' => $payment->paymentId,
                ]);

                return [
                    'status' => 'payment_mismatch',
                    'tramite_id' => $tramite->id,
                ];
            }

            if ($payment->status === 'approved') {
                $estadoAnterior = $tramite->estado;

                $tramite->update([
                    'pago_status' => 'approved',
                    'payment_id' => $payment->paymentId,
                    'estado' => EstadoTramiteAcademico::EnRevision,
                ]);

                TramiteEvento::query()->create([
                    'tramite_id' => $tramite->id,
                    'estado_anterior' => $estadoAnterior,
                    'estado_nuevo' => EstadoTramiteAcademico::EnRevision,
                    'comentario' => 'Pago acreditado por Mercado Pago. Trámite pasado a revisión.',
                    'actor_id' => null,
                    'created_at' => now(),
                ]);

                $tramite->alumno?->user?->notify(
                    new EstadoTramiteActualizadoNotification($tramite, 'Pago acreditado correctamente.'),
                );

                return [
                    'status' => 'approved',
                    'tramite_id' => $tramite->id,
                ];
            }

            $mappedStatus = match ($payment->status) {
                'pending' => 'pending',
                'in_process' => 'in_process',
                'rejected' => 'rejected',
                'cancelled' => 'cancelled',
                default => 'payment_error',
            };

            $tramite->update([
                'pago_status' => $mappedStatus,
                'payment_id' => $payment->paymentId,
            ]);

            return [
                'status' => $mappedStatus,
                'tramite_id' => $tramite->id,
            ];
        });
    }
}
