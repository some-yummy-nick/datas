<?php

namespace App\Support;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $body
    ) {
    }

    public static function capture(): self
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $rawBody = file_get_contents('php://input') ?: '';
        $body = $rawBody === '' ? [] : json_decode($rawBody, true);

        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            rtrim($uri, '/') ?: '/',
            $_GET,
            is_array($body) ? $body : []
        );
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->body[$key] ?? $this->query[$key] ?? $default;
        return max(0, (int) $value);
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->body[$key] ?? $this->query[$key] ?? $default;
        return trim((string) $value);
    }
}
