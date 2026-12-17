<?php
declare(strict_types=1);
namespace App\Core;

/** Secure session bootstrap + idle-timeout handling. */
final class Session
{
    public static function start(bool $https): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('LAYALINA_SID');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }

    /** Returns true when an authenticated session was destroyed because of inactivity. */
    public static function enforceIdleTimeout(int $minutes): bool
    {
        $now = time();
        if (isset($_SESSION['user_id'], $_SESSION['last_activity']) && $now - $_SESSION['last_activity'] > $minutes * 60) {
            self::destroyKeepingLocale();
            return true;
        }
        $_SESSION['last_activity'] = $now;
        return false;
    }

    public static function destroyKeepingLocale(): void
    {
        $locale = $_SESSION['locale'] ?? null;
        $_SESSION = [];
        session_regenerate_id(true);
        if ($locale) {
            $_SESSION['locale'] = $locale;
        }
    }

    public static function get(string $k, mixed $d = null): mixed { return $_SESSION[$k] ?? $d; }
    public static function set(string $k, mixed $v): void { $_SESSION[$k] = $v; }
    public static function forget(string $k): void { unset($_SESSION[$k]); }
}
