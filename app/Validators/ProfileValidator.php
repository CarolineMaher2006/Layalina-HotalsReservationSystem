<?php
declare(strict_types=1);
namespace App\Validators;

final class ProfileValidator extends Validator
{
    protected function rules(): array
    {
        return [
            'full_name' => 'required|string|min:2|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|phone',
            'password' => 'nullable|min:8|max:72|strong',
            'password_confirmation' => 'nullable|same:password',
            'current_password' => 'nullable',
        ];
    }

    protected function crossCheck(array $d, array &$errors): void
    {
        if (!empty($d['password']) && empty($d['current_password'])) {
            $errors['current_password'] = 'Enter your current password to set a new one.';
        }
    }
}
