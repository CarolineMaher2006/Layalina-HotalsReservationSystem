<?php
declare(strict_types=1);
namespace App\Exceptions;

class NotFoundException extends AppException
{
    public function __construct(string $message = 'The page you are looking for could not be found.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 404, [], $previous);
    }
}
