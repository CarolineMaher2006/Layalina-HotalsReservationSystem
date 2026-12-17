<?php
declare(strict_types=1);
namespace App\Models;

final class Payment
{
    public function __construct(public readonly int $id, public readonly int $bookingId, public readonly PaymentMethod $method, public readonly float $amount, public readonly PaymentStatus $status) {}

    public static function fromRow(array $r): self
    {
        return new self((int)$r['id'], (int)$r['booking_id'], PaymentMethod::from($r['method']), (float)$r['amount'], PaymentStatus::from($r['status']));
    }
}
