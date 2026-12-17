<?php
declare(strict_types=1);
namespace App\DTOs;

final class BookingRequest
{
    public function __construct(public readonly int $userId, public readonly int $roomId, public readonly string $checkIn, public readonly string $checkOut, public readonly int $guests) {}
}
