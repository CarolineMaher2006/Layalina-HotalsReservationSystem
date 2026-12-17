<?php
declare(strict_types=1);
namespace App\Exceptions;

/** Base class for every expected, user-presentable failure. The message is safe to show to users. */
class AppException extends \RuntimeException
{
    public function __construct(string $userMessage, protected int $httpStatus = 400, protected array $errors = [], ?\Throwable $previous = null)
    {
        parent::__construct($userMessage, 0, $previous);
    }
    public function httpStatus(): int { return $this->httpStatus; }
    public function errors(): array { return $this->errors; }
}
