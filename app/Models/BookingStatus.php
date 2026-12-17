<?php
declare(strict_types=1);
namespace App\Models;

enum BookingStatus: string
{
    case PendingPayment = 'PENDING_PAYMENT';
    case Confirmed = 'CONFIRMED';
    case Expired = 'EXPIRED';
    case Cancelled = 'CANCELLED';
    case Completed = 'COMPLETED';

    /** Allowed transitions (state machine). */
    public function canMoveTo(self $to): bool
    {
        return match ($this) {
            self::PendingPayment => in_array($to, [self::Confirmed, self::Expired, self::Cancelled], true),
            self::Confirmed => $to === self::Completed,
            default => false,
        };
    }
}
