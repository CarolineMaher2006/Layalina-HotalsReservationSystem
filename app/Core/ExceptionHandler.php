<?php
declare(strict_types=1);
namespace App\Core;

use App\Exceptions\{AppException, CsrfException, DatabaseException, ForbiddenException, NotFoundException, UnauthorizedException, ValidationException};
use PDOException;
use Throwable;

/**
 * THE single place where exceptions become HTTP responses.
 * Controllers/services just throw; nothing else catches. Distinguishes AJAX (JSON) from browser requests,
 * logs unexpected errors, and never leaks SQL, stack traces or credentials to the user.
 */
final class ExceptionHandler
{
    public function __construct(private View $view, private bool $debug) {}

    public function register(Request $request): void
    {
        set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
            if (!(error_reporting() & $no)) {
                return false;
            }
            throw new \ErrorException($str, 0, $no, $file, $line);
        });
        set_exception_handler(function (Throwable $e) use ($request): void {
            $this->handle($e, $request)->send();
        });
    }

    public function handle(Throwable $e, Request $request): Response
    {
        if ($e instanceof PDOException) {
            $e = new DatabaseException('Something went wrong on our side. Please try again shortly.', $e);
        }
        $json = $request->wantsJson();

        if ($e instanceof AppException) {
            if ($e->httpStatus() >= 500) {
                $this->log($e, $request);
            }
            return $this->handleApp($e, $request, $json);
        }

        // Unexpected error: log details, show a friendly message only.
        $this->log($e, $request);
        $generic = Lang::t('Something went wrong on our side. Please try again shortly.');
        if ($json) {
            return Response::json(false, $generic, null, [], 500);
        }
        if ($request->isPost()) {
            Flash::error($generic);
            return Response::redirect($this->back($request));
        }
        return $this->errorPage(500, $generic);
    }

    private function handleApp(AppException $e, Request $request, bool $json): Response
    {
        $msg = Lang::t($e->getMessage());
        $status = $e->httpStatus();

        if ($json) {
            $redirect = $e instanceof UnauthorizedException ? url('/login') : null;
            return Response::json(false, $msg, null, $e->errors(), $status, $redirect);
        }
        if ($e instanceof ValidationException) {
            Flash::error($msg);
            Flash::withForm($request->isPost() ? $request->allPost() : $request->allQuery(), $e->errors());
            return Response::redirect($this->back($request));
        }
        if ($e instanceof UnauthorizedException) {
            Flash::warning($msg);
            return Response::redirect(url('/login'));
        }
        if ($e instanceof ForbiddenException || ($e instanceof NotFoundException && !$request->isPost())) {
            return $this->errorPage($status, $msg);
        }
        // Booking / Payment / Csrf / Database / not-found-on-POST: flash and go back.
        $e instanceof CsrfException ? Flash::warning($msg) : Flash::error($msg);
        return Response::redirect($this->back($request));
    }

    private function errorPage(int $status, string $message): Response
    {
        $tpl = in_array($status, [403, 404], true) ? "errors/$status" : 'errors/500';
        return Response::html($this->view->render($tpl, ['message' => $message, 'title' => (string)$status]), $status);
    }

    private function back(Request $request): string
    {
        $ref = $request->referer();
        $host = parse_url($ref ?? '', PHP_URL_HOST);
        if ($ref && $host === ($_SERVER['HTTP_HOST'] ? explode(':', $_SERVER['HTTP_HOST'])[0] : null)) {
            return $ref;
        }
        return url('/');
    }

    private function log(Throwable $e, Request $request): void
    {
        $ctx = ['uri' => $request->method() . ' ' . $request->path(), 'user' => $_SESSION['user_id'] ?? null, 'class' => $e::class];
        if ($this->debug) {
            $ctx['file'] = $e->getFile() . ':' . $e->getLine();
            $ctx['trace'] = $e->getTraceAsString();
            if ($e->getPrevious()) {
                $ctx['previous'] = $e->getPrevious()->getMessage(); // e.g. the SQL error
            }
        }
        Logger::log('error', $e->getMessage(), $ctx);
    }
}
