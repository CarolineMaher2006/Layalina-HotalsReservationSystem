<?php
declare(strict_types=1);
namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function valid(?string $given): bool
    {
        return is_string($given) && isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $given);
    }
}
