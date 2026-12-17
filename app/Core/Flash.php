<?php
declare(strict_types=1);
namespace App\Core;

/** Flash-message service for server-rendered requests (displayed as toasts by the layout). */
final class Flash
{
    public static function add(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
    public static function success(string $m): void { self::add('success', $m); }
    public static function error(string $m): void { self::add('error', $m); }
    public static function warning(string $m): void { self::add('warning', $m); }
    public static function info(string $m): void { self::add('info', $m); }

    public static function pull(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    /** Remember submitted input + field errors so forms can be re-populated after a redirect. */
    public static function withForm(array $old, array $errors): void
    {
        unset($old['password'], $old['password_confirmation'], $old['_token'], $old['current_password']);
        $_SESSION['_old'] = $old;
        $_SESSION['_errors'] = $errors;
    }

    public static function pullForm(): array
    {
        $r = ['old' => $_SESSION['_old'] ?? [], 'errors' => $_SESSION['_errors'] ?? []];
        unset($_SESSION['_old'], $_SESSION['_errors']);
        return $r;
    }
}
