<?php
declare(strict_types=1);
namespace App\Helpers;

final class DateRange
{
    /** Every night of a stay: check-in inclusive, check-out exclusive. @return string[] Y-m-d */
    public static function nights(string $in, string $out): array
    {
        $d = new \DateTimeImmutable($in);
        $end = new \DateTimeImmutable($out);
        $nights = [];
        while ($d < $end) {
            $nights[] = $d->format('Y-m-d');
            $d = $d->modify('+1 day');
        }
        return $nights;
    }

    public static function count(string $in, string $out): int
    {
        return (int)(new \DateTimeImmutable($in))->diff(new \DateTimeImmutable($out))->format('%r%a');
    }

    public static function valid(?string $d): bool
    {
        if (!$d) {
            return false;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $d);
        return $dt !== false && $dt->format('Y-m-d') === $d;
    }
}
