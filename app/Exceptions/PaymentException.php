<?php
declare(strict_types=1);
namespace App\Exceptions;

class PaymentException extends AppException
{
    public function __construct(string $message = 'The payment could not be processed.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 402, [], $previous);
    }
}
