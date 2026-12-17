<?php
declare(strict_types=1);
namespace App\Repositories\Interfaces;

interface PaymentRepositoryInterface
{
    public function create(int $bookingId, string $method, float $amount, string $status, string $ref, string $message): int;
    public function forBooking(int $bookingId): array;
    public function paginate(array $filters, int $page, int $perPage): array;
}
