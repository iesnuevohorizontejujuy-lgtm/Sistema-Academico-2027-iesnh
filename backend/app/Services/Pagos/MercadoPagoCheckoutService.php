<?php

namespace App\Services\Pagos;

use App\Contracts\Pagos\MercadoPagoGateway;
use App\Services\Pagos\Dto\CreatePreferenceData;
use App\Services\Pagos\Dto\PreferenceResult;

class MercadoPagoCheckoutService
{
    public function __construct(
        private readonly MercadoPagoGateway $gateway,
    ) {}

    /**
     * @param  array{success: string, pending: string, failure: string}  $backUrls
     */
    public function createPreference(
        string $externalReference,
        string $title,
        string $description,
        float $amount,
        string $payerEmail,
        string $payerName,
        array $backUrls,
        ?string $currencyId = null,
    ): PreferenceResult {
        $resolvedCurrency = strtoupper($currencyId ?: (string) config('services.mercadopago.currency_id', 'ARS'));
        $notificationUrl = (string) config('services.mercadopago.webhook_url', '');

        return $this->gateway->createPreference(new CreatePreferenceData(
            externalReference: $externalReference,
            title: $title,
            description: $description,
            amount: $amount,
            currencyId: $resolvedCurrency,
            payerEmail: $payerEmail,
            payerName: $payerName,
            backUrls: $backUrls,
            notificationUrl: $notificationUrl !== '' ? $notificationUrl : null,
        ));
    }
}
