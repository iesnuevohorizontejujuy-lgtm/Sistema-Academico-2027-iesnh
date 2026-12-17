<?php

namespace App\Services\Pagos\Dto;

readonly class CreatePreferenceData
{
    /**
     * @param  array{success: string, pending: string, failure: string}  $backUrls
     */
    public function __construct(
        public string $externalReference,
        public string $title,
        public string $description,
        public float $amount,
        public string $currencyId,
        public string $payerEmail,
        public string $payerName,
        public array $backUrls,
        public ?string $notificationUrl = null,
    ) {}
}
