<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending    = 'pending';
    case Successful = 'successful';
    case Failed     = 'failed';

    public function isTerminal(): bool
    {
        return $this !== self::Pending;
    }
}
