<?php
declare(strict_types=1);
namespace App\Validators;

use App\Exceptions\ValidationException;
use App\Helpers\DateRange;

/**
 * Reusable server-side validation. Subclasses declare rules() like 'required|string|max:120'.
 * Throws ValidationException with per-field messages (handled centrally).
 */
abstract class Validator
{
    /** @return array<string,string> */
    abstract protected function rules(): array;

    /** Hook for cross-field rules. */
    protected function crossCheck(array $data, array &$errors): void {}

    public function validate(array $input): array
    {
        $errors = [];
        $clean = [];
        foreach ($this->rules() as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $input[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $empty = $value === null || $value === '' || $value === [];
            $nullable = in_array('nullable', $rules, true);
            if ($empty) {
                if (in_array('required', $rules, true)) {
                    $errors[$field] = 'This field is required.';
                }
                $clean[$field] = $nullable || !in_array('required', $rules, true) ? ($value === '' ? null : $value) : $value;
                continue;
            }
            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                if ($msg = $this->check($name, $arg, $value, $input)) {
                    $errors[$field] = $msg;
                    break;
                }
            }
            $clean[$field] = $value;
        }
        $this->crossCheck($clean + $input, $errors);
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $clean;
    }

    private function check(string $rule, ?string $arg, mixed $v, array $all): ?string
    {
        switch ($rule) {
            case 'string':
                return is_string($v) ? null : 'Invalid value.';
            case 'min':
                return mb_strlen((string)$v) < (int)$arg ? "Must be at least $arg characters." : null;
            case 'max':
                return mb_strlen((string)$v) > (int)$arg ? "Must not exceed $arg characters." : null;
            case 'email':
                return filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Please enter a valid email address.';
            case 'phone':
                return preg_match('/^\+?[0-9\s\-]{7,20}$/', (string)$v) ? null : 'Please enter a valid phone number.';
            case 'int':
                return filter_var($v, FILTER_VALIDATE_INT) !== false ? null : 'Please enter a whole number.';
            case 'numeric':
                return is_numeric($v) ? null : 'Please enter a valid number.';
            case 'min_value':
                return is_numeric($v) && (float)$v < (float)$arg ? "Must be at least $arg." : null;
            case 'max_value':
                return is_numeric($v) && (float)$v > (float)$arg ? "Must not be more than $arg." : null;
            case 'in':
                return in_array((string)$v, explode(',', (string)$arg), true) ? null : 'Please select a valid option.';
            case 'date':
                return DateRange::valid((string)$v) ? null : 'Please enter a valid date.';
            case 'same':
                return $v === ($all[$arg] ?? null) ? null : 'The values do not match.';
            case 'strong':
                return preg_match('/[A-Za-z]/', (string)$v) && preg_match('/\d/', (string)$v) ? null : 'Use letters and at least one number.';
            case 'array':
                return is_array($v) ? null : 'Invalid selection.';
        }
        return null;
    }
}
