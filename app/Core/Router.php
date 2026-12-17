<?php
declare(strict_types=1);
namespace App\Core;

use App\Exceptions\NotFoundException;
use App\Interfaces\MiddlewareInterface;
use App\Middleware\{AuthMiddleware, CsrfMiddleware, RoleMiddleware};

/** Front-controller router: pattern matching, middleware pipeline, controller resolution through the container. */
final class Router
{
    private array $routes = [];
    private array $groupMiddleware = [];

    public function __construct(private Container $container) {}

    public function group(array $middleware, callable $define): void
    {
        $prev = $this->groupMiddleware;
        $this->groupMiddleware = [...$prev, ...$middleware];
        $define($this);
        $this->groupMiddleware = $prev;
    }

    public function get(string $path, array $handler): void { $this->add('GET', $path, $handler); }
    public function post(string $path, array $handler): void { $this->add('POST', $path, $handler); }

    private function add(string $method, string $path, array $handler): void
    {
        $regex = preg_replace_callback('#\{(\w+)\}#', static fn($m) => $m[1] === 'code' ? '(?P<code>[a-z]+)' : '(?P<' . $m[1] . '>[0-9]+)', $path);
        $this->routes[] = ['method' => $method, 'regex' => '#^' . $regex . '$#', 'handler' => $handler, 'mw' => $this->groupMiddleware];
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $r) {
            if ($r['method'] === $request->method() && preg_match($r['regex'], $request->path(), $m)) {
                $request->params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                $core = function (Request $req) use ($r): Response {
                    [$class, $method] = $r['handler'];
                    return $this->container->get($class)->$method($req);
                };
                $pipeline = $core;
                foreach (array_reverse([new CsrfMiddleware(), ...array_map([$this, 'resolve'], $r['mw'])]) as $mw) {
                    $next = $pipeline;
                    $pipeline = static fn(Request $req): Response => $mw->handle($req, $next);
                }
                return $pipeline($request);
            }
        }
        throw new NotFoundException();
    }

    private function resolve(string $spec): MiddlewareInterface
    {
        if ($spec === 'auth') {
            return new AuthMiddleware();
        }
        if (str_starts_with($spec, 'role:')) {
            return new RoleMiddleware(explode(',', substr($spec, 5)));
        }
        throw new \LogicException("Unknown middleware $spec");
    }
}
