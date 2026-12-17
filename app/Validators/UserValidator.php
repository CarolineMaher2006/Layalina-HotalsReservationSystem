<?php
declare(strict_types=1);
namespace App\Validators;

/** Used by the System Administrator to create/edit accounts. */
final class UserValidator extends Validator
{
    public function __construct(private bool $passwordRequired) {}

    protected function rules(): array
    {
        return [
            'full_name' => 'required|string|min:2|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|phone',
            'role' => 'required|in:CUSTOMER,HOTEL_ADMIN,SYSTEM_ADMIN',
            'password' => ($this->passwordRequired ? 'required' : 'nullable') . '|min:8|max:72|strong',
        ];
    }
}
