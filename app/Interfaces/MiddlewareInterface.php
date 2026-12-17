<?php
declare(strict_types=1);
namespace App\Interfaces;

use App\Core\{Request, Response};

interface MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response;
}
