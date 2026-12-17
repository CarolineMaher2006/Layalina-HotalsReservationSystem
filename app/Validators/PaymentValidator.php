<?php
declare(strict_types=1);
namespace App\Validators;

final class PaymentValidator extends Validator
{
    protected function rules(): array { return ['method' => 'required|in:CARD,WALLET', 'outcome' => 'required|in:success,failure']; }
}
