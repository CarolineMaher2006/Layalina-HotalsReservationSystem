<?php
declare(strict_types=1);

use App\Core\{Csrf, Lang};

function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function t(string $text, array $params = []): string { return Lang::t($text, $params); }
function url(string $path = ''): string { return ($GLOBALS['__base_path'] ?? '') . '/' . ltrim($path, '/'); }
function asset(string $path): string { return url('assets/' . ltrim($path, '/')); }
function media(?int $id): string { return $id ? url('/media/' . $id) : asset('images/placeholder.svg'); }
function csrf_field(): string { return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">'; }
function is_rtl(): bool { return Lang::isRtl(); }

/** Re-populates a form field after a failed submission. */
function old(string $key, mixed $default = ''): mixed
{
    return $GLOBALS['__form']['old'][$key] ?? $default;
}
function field_error(string $key): string
{
    $m = $GLOBALS['__form']['errors'][$key] ?? null;
    return $m ? '<p class="field-error" role="alert">' . e(t($m)) . '</p>' : '';
}
function has_error(string $key): bool { return isset($GLOBALS['__form']['errors'][$key]); }

/** Picks the Arabic column when the UI is Arabic and a translation exists. */
function loc(array $row, string $field): string
{
    if (Lang::isRtl() && !empty($row[$field . '_ar'])) {
        return (string)$row[$field . '_ar'];
    }
    return (string)($row[$field] ?? '');
}

function money(float|int|string $amount): string
{
    $n = number_format((float)$amount, 0);
    return Lang::isRtl() ? $n . ' ج.م' : 'EGP ' . $n;
}
function fmt_date(?string $d, string $format = 'd M Y'): string
{
    return $d ? date($format, strtotime($d)) : '—';
}
function auth_user(): ?array
{
    return empty($_SESSION['user_id']) ? null : ['id' => (int)$_SESSION['user_id'], 'name' => $_SESSION['name'] ?? '', 'role' => $_SESSION['role'] ?? ''];
}
function stars(int $n): string
{
    return str_repeat('<i class="fa-solid fa-star"></i>', $n) . str_repeat('<i class="fa-regular fa-star"></i>', max(0, 5 - $n));
}
function status_label(string $s): string
{
    return t(match ($s) {
        'PENDING_PAYMENT' => 'Pending Payment', 'CONFIRMED' => 'Confirmed', 'EXPIRED' => 'Expired',
        'CANCELLED' => 'Cancelled', 'COMPLETED' => 'Completed', 'SUCCESSFUL' => 'Successful', 'FAILED' => 'Failed',
        default => $s,
    });
}
function status_class(string $s): string
{
    return match ($s) {
        'CONFIRMED', 'SUCCESSFUL' => 'badge-success', 'PENDING_PAYMENT' => 'badge-warning',
        'EXPIRED', 'FAILED', 'CANCELLED' => 'badge-danger', 'COMPLETED' => 'badge-info', default => 'badge-muted',
    };
}
function query_with(array $override = []): string
{
    return '?' . http_build_query(array_filter(array_merge($_GET, $override), static fn($v) => $v !== '' && $v !== null && $v !== []));
}
