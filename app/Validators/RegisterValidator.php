<?php
declare(strict_types=1);
namespace App\Validators;

final class RegisterValidator extends Validator
{
    protected function rules(): array
    {
        return [
            'full_name' => 'required|string|min:2|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|phone',
            'password' => 'required|min:8|max:72|strong',
            'password_confirmation' => 'required|same:password',
        ];
    }
}
