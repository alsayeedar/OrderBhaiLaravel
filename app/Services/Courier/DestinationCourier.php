<?php

namespace App\Services\Courier;

interface DestinationCourier
{
    public function destinations(string $level, ?int $parent): array;

    public function quote(array $parcel, string $cod): float;
}
