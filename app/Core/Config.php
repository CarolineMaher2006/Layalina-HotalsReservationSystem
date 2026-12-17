<?php
declare(strict_types=1);
namespace App\Core;

/** Reads config/*.php files with dot notation: Config::get('app.hold_minutes'). */
final class Config
{
    private static array $files = [];

    public static function get(string $path, mixed $default = null): mixed
    {
        $parts = explode('.', $path);
        $file = array_shift($parts);
        self::$files[$file] ??= is_file(BASE_PATH . "/config/$file.php") ? require BASE_PATH . "/config/$file.php" : [];
        $value = self::$files[$file];
        foreach ($parts as $p) {
            if (!is_array($value) || !array_key_exists($p, $value)) {
                return $default;
            }
            $value = $value[$p];
        }
        return $value;
    }
}
