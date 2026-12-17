<?php
declare(strict_types=1);
namespace App\Models;

final class Room
{
    public function __construct(
        public readonly int $id, public readonly int $hotelId, public readonly string $name,
        public readonly int $capacity, public readonly float $pricePerNight, public readonly int $quantity,
        public readonly bool $isActive,
    ) {}

    public static function fromRow(array $r): self
    {
        return new self((int)$r['id'], (int)$r['hotel_id'], $r['name'], (int)$r['capacity'], (float)$r['price_per_night'], (int)$r['quantity'], (bool)$r['is_active']);
    }
}
