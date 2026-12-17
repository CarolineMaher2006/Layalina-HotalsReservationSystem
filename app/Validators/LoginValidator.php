<?php
declare(strict_types=1);
namespace App\Validators;

final class LoginValidator extends Validator
{
    protected function rules(): array { return ['email' => 'required|email', 'password' => 'required']; }
}
