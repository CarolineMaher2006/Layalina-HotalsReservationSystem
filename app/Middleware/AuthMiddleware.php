<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\{Request, Response};
use App\Exceptions\UnauthorizedException;
use App\Interfaces\MiddlewareInterface;

final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if (empty($_SESSION['user_id'])) {
            throw new UnauthorizedException(!empty($_SESSION['_expired']) ? 'Your session has expired. Please log in again.' : 'Please log in to continue.');
        }
        return $next($request);
    }
}
