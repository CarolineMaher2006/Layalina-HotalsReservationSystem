<?php
declare(strict_types=1);
namespace App\Core;

/** Arabic/English support. English text is the key; Arabic comes from resources/lang/ar.php. */
final class Lang
{
    private static ?array $ar = null;
    private static string $locale = 'en';

    public static function init(): void
    {
        $l = $_SESSION['locale'] ?? ($_COOKIE['lang'] ?? 'en');
        self::$locale = in_array($l, ['en', 'ar'], true) ? $l : 'en';
    }

    public static function locale(): string { return self::$locale; }
    public static function isRtl(): bool { return self::$locale === 'ar'; }

    public static function set(string $l): void
    {
        $l = in_array($l, ['en', 'ar'], true) ? $l : 'en';
        $_SESSION['locale'] = $l;
        self::$locale = $l;
        if (!headers_sent()) {
            setcookie('lang', $l, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        }
    }

    public static function t(string $text, array $params = []): string
    {
        if (self::$locale === 'ar') {
            self::$ar ??= require BASE_PATH . '/resources/lang/ar.php';
            $text = self::$ar[$text] ?? $text;
        }
        foreach ($params as $k => $v) {
            $text = str_replace(':' . $k, (string)$v, $text);
        }
        return $text;
    }
}
