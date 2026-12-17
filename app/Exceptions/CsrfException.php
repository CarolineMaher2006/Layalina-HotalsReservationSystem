<?php
declare(strict_types=1);
namespace App\Exceptions;

class CsrfException extends AppException
{
    public function __construct(string $message = 'Your session has expired. Please try again.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 419, [], $previous);
    }
}
