<?php

namespace App\Support;

final class RedisClient
{
    private mixed $socket = null;

    public function get(string $key): ?string
    {
        $result = $this->command('GET', $key);
        return is_string($result) ? $result : null;
    }

    public function set(string $key, string $value, ?int $ttl = null): mixed
    {
        return $ttl === null
            ? $this->command('SET', $key, $value)
            : $this->command('SET', $key, $value, 'EX', (string) $ttl);
    }

    public function del(string $key): mixed
    {
        return $this->command('DEL', $key);
    }

    public function incr(string $key, int $ttl = 60): int
    {
        $count = (int) $this->command('INCR', $key);
        if ($count === 1) {
            $this->command('EXPIRE', $key, (string) $ttl);
        }
        return $count;
    }

    public function acquireLock(string $key, int $ttl = 10): bool
    {
        return $this->command('SET', $key, '1', 'NX', 'EX', (string) $ttl) === 'OK';
    }

    public function releaseLock(string $key): void
    {
        $this->del($key);
    }

    private function command(string ...$parts): mixed
    {
        $socket = $this->socket();
        $payload = '*' . count($parts) . "\r\n";
        foreach ($parts as $part) {
            $payload .= '$' . strlen($part) . "\r\n" . $part . "\r\n";
        }

        fwrite($socket, $payload);
        return $this->parse($socket);
    }

    private function socket(): mixed
    {
        if ($this->socket) {
            return $this->socket;
        }

        $host = env_value('REDIS_HOST', 'redis');
        $port = (int) env_value('REDIS_PORT', '6379');
        $socket = fsockopen($host, $port, $errno, $errstr, 2);

        if (!$socket) {
            throw new \RuntimeException("Redis connection failed: {$errstr}");
        }

        return $this->socket = $socket;
    }

    private function parse(mixed $socket): mixed
    {
        $line = fgets($socket);
        if ($line === false) {
            throw new \RuntimeException('Redis returned an empty response');
        }

        $type = $line[0];
        $payload = rtrim(substr($line, 1), "\r\n");

        return match ($type) {
            '+' => $payload,
            ':' => (int) $payload,
            '$' => $this->parseBulk($socket, (int) $payload),
            '-' => throw new \RuntimeException("Redis error: {$payload}"),
            default => throw new \RuntimeException("Unsupported Redis response: {$line}"),
        };
    }

    private function parseBulk(mixed $socket, int $length): ?string
    {
        if ($length < 0) {
            return null;
        }

        $data = $length === 0 ? '' : fread($socket, $length);
        fread($socket, 2);
        return $data;
    }
}
