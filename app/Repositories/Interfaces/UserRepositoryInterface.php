<?php
declare(strict_types=1);
namespace App\Repositories\Interfaces;

use App\Models\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;
    public function findByEmail(string $email): ?User;
    public function findRow(int $id): ?array;
    public function emailExists(string $email, ?int $exceptId = null): bool;
    public function create(array $data): int;
    public function update(int $id, array $data): void;
    public function updatePassword(int $id, string $hash): void;
    public function setActive(int $id, bool $active): void;
    public function touchLogin(int $id): void;
    /** @return array{0: array, 1: int} rows + total */
    public function paginate(?string $role, string $search, int $page, int $perPage): array;
    public function adminsWithHotels(): array;
    public function activeHotelAdmins(): array;
}
