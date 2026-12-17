<?php
declare(strict_types=1);
namespace App\Repositories\Interfaces;

use App\Models\{Booking, BookingStatus};

interface BookingRepositoryInterface
{
    public function create(array $data): int;
    public function find(int $id): ?Booking;
    /** Locks the booking row (inside a transaction) and returns it with DB-clock seconds_left. */
    public function lockForUpdate(int $id): ?Booking;
    public function findDetailed(int $id): ?array;
    public function setStatus(int $id, BookingStatus $from, BookingStatus $to, string $note, bool $confirmed = false): bool;
    public function history(int $id): array;
    public function consumingOverlapping(array $roomIds, string $in, string $out): array;
    public function dueForExpiry(): array;
    public function dueForCompletion(): array;
    public function paginate(array $filters, int $page, int $perPage): array;
    public function hasActiveForRoom(int $roomId): bool;
}
