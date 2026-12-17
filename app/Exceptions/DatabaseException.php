<?php
declare(strict_types=1);
namespace App\Exceptions;

class DatabaseException extends AppException
{
    public function __construct(string $message = 'Something went wrong on our side. Please try again shortly.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 500, [], $previous);
    }
}
