<?php
declare(strict_types=1);
namespace App\DTOs;

final class SearchCriteria
{
    public function __construct(
        public readonly ?int $cityId = null,
        public readonly ?string $checkIn = null,
        public readonly ?string $checkOut = null,
        public readonly int $guests = 1,
        public readonly ?float $minPrice = null,
        public readonly ?float $maxPrice = null,
        public readonly int $minRating = 0,
        /** @var int[] */ public readonly array $facilityIds = [],
        public readonly string $sort = 'recommended',
        public readonly int $page = 1,
        public readonly int $perPage = 9,
    ) {}

    public function hasDates(): bool { return $this->checkIn !== null && $this->checkOut !== null; }
}
