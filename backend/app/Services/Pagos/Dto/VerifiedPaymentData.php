<?php

namespace App\Services\Pagos\Dto;

readonly class VerifiedPaymentData
{
    public function __construct(
        public string $paymentId,
        public string $status,
        public ?string $statusDetail,
        public string $externalReference,
        public float $transactionAmount,
        public string $currencyId,
    ) {}
}
