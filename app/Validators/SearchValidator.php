<?php
declare(strict_types=1);
namespace App\Validators;

use App\DTOs\SearchCriteria;
use App\Exceptions\ValidationException;
use App\Helpers\DateRange;

/** Turns query-string input into a validated SearchCriteria. */
final class SearchValidator
{
    public function validate(array $q): SearchCriteria
    {
        $errors = [];
        $in = trim((string)($q['check_in'] ?? ''));
        $out = trim((string)($q['check_out'] ?? ''));
        if (($in === '') xor ($out === '')) {
            $errors[$in === '' ? 'check_in' : 'check_out'] = 'Please select both check-in and check-out dates.';
        } elseif ($in !== '') {
            if (!DateRange::valid($in)) {
                $errors['check_in'] = 'Please enter a valid date.';
            } elseif (!DateRange::valid($out)) {
                $errors['check_out'] = 'Please enter a valid date.';
            } elseif ($in < date('Y-m-d')) {
                $errors['check_in'] = 'Check-in cannot be in the past.';
            } elseif ($out <= $in) {
                $errors['check_out'] = 'Please select a valid check-out date.';
            } elseif (DateRange::count($in, $out) > BookingValidator::MAX_NIGHTS) {
                $errors['check_out'] = 'Stays are limited to ' . BookingValidator::MAX_NIGHTS . ' nights.';
            }
        }
        $min = $this->price($q['min_price'] ?? '', 'min_price', $errors);
        $max = $this->price($q['max_price'] ?? '', 'max_price', $errors);
        if ($min !== null && $max !== null && $max < $min) {
            $errors['max_price'] = 'Maximum price must be greater than minimum price.';
        }
        $guests = (int)($q['guests'] ?? 1);
        if ($guests < 1 || $guests > 20) {
            $errors['guests'] = 'Please enter a valid number of guests.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        $sort = in_array($q['sort'] ?? '', ['recommended', 'price_asc', 'price_desc', 'rating', 'name'], true) ? $q['sort'] : 'recommended';
        $fac = array_values(array_filter(array_map('intval', (array)($q['facilities'] ?? [])), static fn($i) => $i > 0));
        return new SearchCriteria(
            ($q['city_id'] ?? '') !== '' ? (int)$q['city_id'] : null, $in ?: null, $out ?: null, $guests, $min, $max,
            max(0, min(5, (int)($q['rating'] ?? 0))), $fac, $sort, max(1, (int)($q['page'] ?? 1)),
        );
    }

    private function price(mixed $v, string $field, array &$errors): ?float
    {
        $v = trim((string)$v);
        if ($v === '') {
            return null;
        }
        if (!is_numeric($v) || (float)$v < 0) {
            $errors[$field] = 'Prices cannot be negative.';
            return null;
        }
        return (float)$v;
    }
}
