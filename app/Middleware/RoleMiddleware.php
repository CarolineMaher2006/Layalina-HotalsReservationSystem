<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\{Request, Response};
use App\Exceptions\{ForbiddenException, UnauthorizedException};
use App\Interfaces\MiddlewareInterface;

/** Server-side role-based access control (SR-4.2.3). */
final class RoleMiddleware implements MiddlewareInterface
{
    /** @param string[] $roles */
    public function __construct(private array $roles) {}

    public function handle(Request $request, callable $next): Response
    {
        if (empty($_SESSION['user_id'])) {
            throw new UnauthorizedException('Please log in to continue.');
        }
        if (!in_array($_SESSION['role'] ?? '', $this->roles, true)) {
            throw new ForbiddenException();
        }
        return $next($request);
    }
}
