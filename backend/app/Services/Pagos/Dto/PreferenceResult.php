<?php

namespace App\Services\Pagos\Dto;

readonly class PreferenceResult
{
    public function __construct(
        public string $preferenceId,
        public string $checkoutUrl,
    ) {}
}
