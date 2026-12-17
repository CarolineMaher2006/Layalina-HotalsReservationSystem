<?php
declare(strict_types=1);
namespace App\Core;

final class Request
{
    public function __construct(
        private string $method,
        private string $path,
        private array $query,
        private array $post,
        private array $files,
        private array $server,
        public array $params = [],
    ) {}

    public static function capture(): self
    {
        $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $base = rtrim($script === '/' ? '' : $script, '/');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base)) ?: '/';
        }
        $GLOBALS['__base_path'] = $base;
        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), '/' . trim(rawurldecode($uri), '/'), $_GET, $_POST, $_FILES, $_SERVER);
    }

    public function method(): string { return $this->method; }
    public function path(): string { return $this->path === '//' ? '/' : $this->path; }
    public function isPost(): bool { return $this->method === 'POST'; }
    public function query(string $k, mixed $d = null): mixed { return $this->query[$k] ?? $d; }
    public function post(string $k, mixed $d = null): mixed { return $this->post[$k] ?? $d; }
    public function input(string $k, mixed $d = null): mixed { return $this->post[$k] ?? $this->query[$k] ?? $d; }
    public function allPost(): array { return $this->post; }
    public function allQuery(): array { return $this->query; }
    public function file(string $k): ?array { return $this->files[$k] ?? null; }
    public function param(string $k): mixed { return $this->params[$k] ?? null; }
    public function ip(): string { return $this->server['REMOTE_ADDR'] ?? ''; }

    /** True for fetch/XHR calls that expect JSON. */
    public function wantsJson(): bool
    {
        return strtolower($this->server['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || str_contains($this->server['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_starts_with($this->path(), '/api/');
    }

    public function header(string $name): ?string
    {
        return $this->server['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? null;
    }

    public function referer(): ?string { return $this->server['HTTP_REFERER'] ?? null; }

    public function isHttps(): bool
    {
        return ($this->server['HTTPS'] ?? '') !== '' && $this->server['HTTPS'] !== 'off'
            || ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
}
