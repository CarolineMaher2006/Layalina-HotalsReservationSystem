<?php
declare(strict_types=1);
namespace App\Validators;

use App\Helpers\DateRange;

final class BookingValidator extends Validator
{
    public const MAX_NIGHTS = 30;

    protected function rules(): array
    {
        return ['room_id' => 'required|int', 'check_in' => 'required|date', 'check_out' => 'required|date', 'guests' => 'required|int|min_value:1|max_value:20'];
    }

    protected function crossCheck(array $d, array &$errors): void
    {
        if (isset($errors['check_in']) || isset($errors['check_out'])) {
            return;
        }
        if ($d['check_in'] < date('Y-m-d')) {
            $errors['check_in'] = 'Check-in cannot be in the past.';
        } elseif ($d['check_out'] <= $d['check_in']) {
            $errors['check_out'] = 'Please select a valid check-out date.';
        } elseif (DateRange::count($d['check_in'], $d['check_out']) > self::MAX_NIGHTS) {
            $errors['check_out'] = 'Stays are limited to ' . self::MAX_NIGHTS . ' nights.';
        }
    }
}
