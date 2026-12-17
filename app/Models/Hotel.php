<?php
declare(strict_types=1);
namespace App\Models;

final class Hotel
{
    public function __construct(public readonly int $id, public readonly string $name, public readonly bool $isActive) {}

    public static function fromRow(array $r): self
    {
        return new self((int)$r['id'], $r['name'], (bool)$r['is_active']);
    }
}
