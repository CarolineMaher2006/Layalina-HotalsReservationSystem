<?php
declare(strict_types=1);
namespace App\Middleware;

use App\Core\{Csrf, Request, Response};
use App\Exceptions\CsrfException;
use App\Interfaces\MiddlewareInterface;

/** Every state-changing (POST) request must carry the session CSRF token. */
final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if ($request->isPost()) {
            $token = $request->post('_token') ?? $request->header('X-CSRF-Token');
            if (!Csrf::valid($token)) {
                throw new CsrfException();
            }
        }
        return $next($request);
    }
}
