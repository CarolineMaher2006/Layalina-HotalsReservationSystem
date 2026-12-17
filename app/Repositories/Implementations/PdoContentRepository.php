<?php
declare(strict_types=1);
namespace App\Repositories\Implementations;

final class PdoContentRepository extends PdoRepository
{
    public function testimonials(int $limit = 6): array
    {
        return $this->all("SELECT * FROM testimonials ORDER BY id LIMIT $limit");
    }
}
