<?php

namespace App\Services\Courier\DTOs;

final readonly class ShipmentResult
{
    public function __construct(
        public string $trackingCode,
        public array $raw = [],
    ) {}
}
