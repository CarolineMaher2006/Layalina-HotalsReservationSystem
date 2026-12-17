<?php
declare(strict_types=1);
namespace App\Models;

final class User
{
    public function __construct(
        public readonly int $id, public readonly string $fullName, public readonly string $email,
        public readonly ?string $phone, public readonly string $passwordHash, public readonly Role $role,
        public readonly bool $isActive,
    ) {}

    public static function fromRow(array $r): self
    {
        return new self((int)$r['id'], $r['full_name'], $r['email'], $r['phone'], $r['password_hash'], Role::from($r['role']), (bool)$r['is_active']);
    }
}
