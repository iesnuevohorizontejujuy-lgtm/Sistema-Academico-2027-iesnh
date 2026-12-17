<?php

namespace App\Services\Pagos;

use App\Contracts\Pagos\MercadoPagoGateway;
use App\Services\Pagos\Dto\CreatePreferenceData;
use App\Services\Pagos\Dto\PreferenceResult;
use App\Services\Pagos\Dto\VerifiedPaymentData;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\MercadoPagoConfig;
use RuntimeException;

class MercadoPagoSdkGateway implements MercadoPagoGateway
{
    public function createPreference(CreatePreferenceData $data): PreferenceResult
    {
        $this->configureToken();

        $client = new PreferenceClient;
        $payload = [
            'external_reference' => $data->externalReference,
            'items' => [
                [
                    'title' => $data->title,
                    'description' => $data->description,
                    'quantity' => 1,
                    'unit_price' => round($data->amount, 2),
                    'currency_id' => $data->currencyId,
                ],
            ],
            'payer' => [
                'name' => $data->payerName,
                'email' => $data->payerEmail,
            ],
            'back_urls' => $data->backUrls,
            'auto_return' => 'approved',
        ];

        if ($data->notificationUrl !== null && $data->notificationUrl !== '') {
            $payload['notification_url'] = $data->notificationUrl;
        }

        $preference = $client->create($payload);
        $isSandbox = config('services.mercadopago.environment') === 'sandbox';
        $checkoutUrl = $isSandbox
            ? ($preference->sandbox_init_point ?: $preference->init_point)
            : $preference->init_point;

        if (empty($preference->id) || empty($checkoutUrl)) {
            throw new RuntimeException('Mercado Pago no devolvió una preferencia de pago válida.');
        }

        return new PreferenceResult(
            preferenceId: (string) $preference->id,
            checkoutUrl: (string) $checkoutUrl,
        );
    }

    public function getPayment(string $paymentId): VerifiedPaymentData
    {
        $this->configureToken();

        $client = new PaymentClient;
        $payment = $client->get((int) $paymentId);

        return new VerifiedPaymentData(
            paymentId: (string) $payment->id,
            status: (string) $payment->status,
            statusDetail: $payment->status_detail !== null ? (string) $payment->status_detail : null,
            externalReference: (string) ($payment->external_reference ?? ''),
            transactionAmount: (float) ($payment->transaction_amount ?? 0),
            currencyId: (string) ($payment->currency_id ?? ''),
        );
    }

    private function configureToken(): void
    {
        $token = (string) config('services.mercadopago.access_token');

        if ($token === '') {
            throw new RuntimeException('Falta configurar MERCADOPAGO_ACCESS_TOKEN.');
        }

        MercadoPagoConfig::setAccessToken($token);
    }
}
