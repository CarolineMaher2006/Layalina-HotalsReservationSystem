<?php
declare(strict_types=1);
namespace App\DTOs;

final class GatewayResult
{
    public function __construct(public readonly bool $success, public readonly string $reference, public readonly string $message) {}
}
