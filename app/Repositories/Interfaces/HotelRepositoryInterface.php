<?php
declare(strict_types=1);
namespace App\Repositories\Interfaces;

use App\DTOs\SearchCriteria;

interface HotelRepositoryInterface
{
    public function candidateRooms(SearchCriteria $c): array;
    public function summaries(array $ids): array;
    public function findById(int $id): ?array;
    public function facilitiesFor(array $hotelIds): array;
    public function allFacilities(): array;
    public function hotelFacilityIds(int $hotelId): array;
    public function cities(): array;
    public function featured(int $limit): array;
    public function images(int $hotelId): array;
    public function create(array $data): int;
    public function update(int $id, array $data): void;
    public function setActive(int $id, bool $active): void;
    public function syncFacilities(int $hotelId, array $facilityIds): void;
    public function addImage(int $hotelId, int $imageId): void;
    public function removeImage(int $hotelId, int $hotelImageId): ?int;
    public function makeCover(int $hotelId, int $hotelImageId): void;
    public function listForAdmin(?int $adminUserId): array;
    public function isAssigned(int $userId, int $hotelId): bool;
    public function assign(int $userId, int $hotelId): bool;
    public function unassign(int $userId, int $hotelId): void;
    public function assignments(): array;
    public function assignedHotelIds(int $userId): array;
}
