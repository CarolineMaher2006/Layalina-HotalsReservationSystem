<?php
declare(strict_types=1);
namespace App\Services;

use App\Exceptions\BookingException;

/** Hotel comparison list (FR "Hotel Exploration and Comparison"). Session-based: no table needed. */
final class ComparisonService
{
    public function __construct(private int $max) {}

    public function ids(): array { return array_values($_SESSION['compare'] ?? []); }

    public function add(int $id): void
    {
        $ids = $this->ids();
        if (in_array($id, $ids, true)) {
            return;
        }
        if (count($ids) >= $this->max) {
            throw new BookingException("You can compare up to {$this->max} hotels at a time. Remove one first.");
        }
        $_SESSION['compare'] = [...$ids, $id];
    }

    public function remove(int $id): void
    {
        $_SESSION['compare'] = array_values(array_filter($this->ids(), static fn($i) => $i !== $id));
    }

    public function clear(): void { unset($_SESSION['compare']); }
}
