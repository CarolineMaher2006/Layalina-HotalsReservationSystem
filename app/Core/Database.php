<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

/** PDO factory — the single place where the connection is configured. */
final class Database
{
    public static function connect(array $cfg): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $cfg['name']);
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Keep the DB clock (used for booking expiry) in the same zone as PHP dates.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        return $pdo;
    }
}
