<?php
declare(strict_types=1);
namespace App\Exceptions;

class BookingException extends AppException
{
    public function __construct(string $message = 'Unable to complete your reservation. Please try again.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 409, [], $previous);
    }
}
