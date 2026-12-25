<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case Unpaid = 'unpaid';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for review',
            self::Unpaid => 'Waiting for payment',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }
}
