<?php
declare(strict_types=1);
namespace App\Models;

final class Booking
{
    public function __construct(
        public readonly int $id, public readonly string $reference, public readonly int $userId,
        public readonly int $hotelId, public readonly int $roomId, public readonly string $checkIn,
        public readonly string $checkOut, public readonly int $guests, public readonly float $totalPrice,
        public readonly BookingStatus $status,
        /** Seconds left before expiry, computed by the DATABASE clock (authoritative). */
        public readonly int $secondsLeft,
    ) {}

    public static function fromRow(array $r): self
    {
        return new self((int)$r['id'], $r['reference'], (int)$r['user_id'], (int)$r['hotel_id'], (int)$r['room_id'],
            $r['check_in'], $r['check_out'], (int)$r['guests'], (float)$r['total_price'],
            BookingStatus::from($r['status']), max(0, (int)($r['seconds_left'] ?? 0)));
    }

    public function isPayable(): bool
    {
        return $this->status === BookingStatus::PendingPayment && $this->secondsLeft > 0;
    }
}
