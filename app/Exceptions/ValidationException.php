<?php
declare(strict_types=1);
namespace App\Exceptions;

/** Carries field => message pairs so forms can show errors next to inputs. */
class ValidationException extends AppException
{
    public function __construct(array $errors, string $message = 'Please correct the highlighted fields.')
    {
        parent::__construct($message, 422, $errors);
    }
}
