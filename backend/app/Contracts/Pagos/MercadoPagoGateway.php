<?php

namespace App\Contracts\Pagos;

use App\Services\Pagos\Dto\CreatePreferenceData;
use App\Services\Pagos\Dto\PreferenceResult;
use App\Services\Pagos\Dto\VerifiedPaymentData;

interface MercadoPagoGateway
{
    public function createPreference(CreatePreferenceData $data): PreferenceResult;

    public function getPayment(string $paymentId): VerifiedPaymentData;
}
