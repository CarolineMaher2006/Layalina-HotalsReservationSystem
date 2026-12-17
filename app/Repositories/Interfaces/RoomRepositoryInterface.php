<?php
declare(strict_types=1);
namespace App\Repositories\Interfaces;

use App\Models\Room;

interface RoomRepositoryInterface
{
    public function find(int $id): ?array;
    public function findModel(int $id): ?Room;
    /** SELECT ... FOR UPDATE: serialises concurrent reservations of the same room type. Needs an open transaction. */
    public function lockForUpdate(int $id): ?Room;
    public function forHotel(int $hotelId, bool $onlyActive): array;
    public function forHotels(array $hotelIds): array;
    public function create(array $data): int;
    public function update(int $id, array $data): void;
    public function setActive(int $id, bool $active): void;
    public function delete(int $id): void;
    public function imagesFor(array $roomIds): array;
    public function addImage(int $roomId, int $imageId): void;
    public function removeImage(int $roomId, int $roomImageId): ?int;
    public function blocksOverlapping(array $roomIds, string $in, string $out): array;
    public function blocks(int $roomId): array;
    public function addBlock(int $roomId, string $start, string $end, int $units, string $reason): void;
    public function findBlock(int $blockId): ?array;
    public function deleteBlock(int $blockId): void;
}
