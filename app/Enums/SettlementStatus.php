<?php

namespace App\Enums;

enum SettlementStatus: string
{
    case Pending = 'pending';
    case Settled = 'settled';
    case Short = 'short';
    case Excess = 'excess';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Settled => 'Settled',
            self::Short => 'Short',
            self::Excess => 'Excess',
        };
    }
}
