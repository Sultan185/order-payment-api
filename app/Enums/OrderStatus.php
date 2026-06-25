<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending   = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending   => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function canAcceptPayment(): bool
    {
        return $this === self::Confirmed;
    }

    public function canBeDeleted(): bool
    {
        return $this !== self::Confirmed;
    }
}
