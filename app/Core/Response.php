<?php
declare(strict_types=1);
namespace App\Core;

/** Immutable-ish HTTP response + reusable JSON helpers (consistent API envelope). */
final class Response
{
    public function __construct(private string $body = '', private int $status = 200, private array $headers = []) {}

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function redirect(string $to, int $status = 302): self
    {
        return new self('', $status, ['Location' => $to]);
    }

    /** Envelope: {success, message, errors, data} */
    public static function json(bool $success, string $message = '', mixed $data = null, array $errors = [], int $status = 200, ?string $redirect = null): self
    {
        $payload = ['success' => $success, 'message' => $message, 'errors' => $errors, 'data' => $data];
        if ($redirect !== null) {
            $payload['redirect'] = $redirect;
        }
        return new self(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $status, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public static function raw(string $body, string $contentType, array $headers = [], int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => $contentType] + $headers);
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $k => $v) {
                header("$k: $v");
            }
        }
        echo $this->body;
    }
}
