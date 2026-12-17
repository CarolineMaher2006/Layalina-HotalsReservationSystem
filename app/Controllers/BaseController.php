<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Flash, Request, Response, View};

/** Controllers only translate HTTP <-> services. No SQL, no business rules, no try/catch (central handler). */
abstract class BaseController
{
    public function __construct(protected View $view) {}

    protected function render(string $template, array $data = []): Response
    {
        return Response::html($this->view->render($template, $data));
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect(url($path));
    }

    /** Redirect for browsers, JSON envelope for AJAX. */
    protected function done(Request $r, string $message, string $to, string $type = 'success', mixed $data = null): Response
    {
        if ($r->wantsJson()) {
            return Response::json(true, $message, $data, [], 200, url($to));
        }
        Flash::add($type, $message);
        return $this->redirect($to);
    }

    protected function user(): array
    {
        return ['id' => (int)$_SESSION['user_id'], 'role' => (string)$_SESSION['role']];
    }

    protected function id(Request $r, string $name = 'id'): int
    {
        return (int)$r->param($name);
    }

    /** Only allow same-site relative redirects (prevents open redirect). */
    protected function safeNext(?string $next): ?string
    {
        return $next && str_starts_with($next, '/') && !str_starts_with($next, '//') && !str_contains($next, '\\') ? $next : null;
    }
}
