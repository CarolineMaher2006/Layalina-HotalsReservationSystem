<?php
declare(strict_types=1);
namespace App\Exceptions;

class ForbiddenException extends AppException
{
    public function __construct(string $message = 'You do not have permission to perform this action.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 403, [], $previous);
    }
}
