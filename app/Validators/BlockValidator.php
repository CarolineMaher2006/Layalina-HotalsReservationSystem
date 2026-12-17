<?php
declare(strict_types=1);
namespace App\Validators;

final class BlockValidator extends Validator
{
    protected function rules(): array
    {
        return ['start_date' => 'required|date', 'end_date' => 'required|date', 'units' => 'required|int|min_value:1', 'reason' => 'nullable|max:160'];
    }

    protected function crossCheck(array $d, array &$errors): void
    {
        if (!isset($errors['start_date'], $errors['end_date']) && ($d['end_date'] ?? '') <= ($d['start_date'] ?? '')) {
            $errors['end_date'] = 'The end date must be after the start date.';
        }
    }
}
