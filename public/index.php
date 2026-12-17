<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\{Config, Container, Env, ExceptionHandler, Flash, Lang, Request, Response, Router, Session, View};
use App\Exceptions\UnauthorizedException;

Env::load(BASE_PATH . '/.env');
date_default_timezone_set((string)Config::get('app.timezone', 'Africa/Cairo'));
$debug = (bool)Config::get('app.debug');
ini_set('display_errors', '0');           // errors are logged, never shown to users
error_reporting(E_ALL);

$request = Request::capture();
$view = new View();
$handler = new ExceptionHandler($view, $debug);
$handler->register($request);

try {
    // HTTPS enforcement (SRS DC4 / SR-4.2.5) when enabled behind a TLS-capable server.
    if (Config::get('app.force_https') && !$request->isHttps()) {
        Response::redirect('https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), 301)->send();
        exit;
    }
    foreach (['X-Frame-Options: SAMEORIGIN', 'X-Content-Type-Options: nosniff', 'Referrer-Policy: strict-origin-when-cross-origin'] as $h) {
        header($h);
    }
    Session::start($request->isHttps());
    Lang::init();
    $GLOBALS['__form'] = Flash::pullForm();

    $container = new Container();
    $container->instance(View::class, $view);
    $container->instance(Container::class, $container);
    (require BASE_PATH . '/config/container.php')($container);

    // Idle timeout → friendly "session expired" message
    if (Session::enforceIdleTimeout((int)Config::get('app.session_idle_minutes', 120))) {
        $_SESSION['_expired'] = true;
        throw new UnauthorizedException('Your session has expired. Please log in again.');
    }
    // Lazy unread-count for the navbar badge
    $GLOBALS['__unread'] = static fn(): int => empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'CUSTOMER' ? 0
        : $container->get(\App\Services\NotificationService::class)->unreadCount((int)$_SESSION['user_id']);

    $router = new Router($container);
    (require BASE_PATH . '/routes/web.php')($router);
    $router->dispatch($request)->send();
} catch (Throwable $e) {
    $handler->handle($e, $request)->send();
}
