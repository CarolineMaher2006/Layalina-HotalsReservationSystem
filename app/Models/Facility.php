<?php
declare(strict_types=1);
namespace App\Models;

final class Facility
{
    public function __construct(public readonly int $id, public readonly string $name, public readonly string $nameAr, public readonly string $icon) {}

    public static function fromRow(array $r): self
    {
        return new self((int)$r['id'], $r['name'], $r['name_ar'], $r['icon']);
    }
}
