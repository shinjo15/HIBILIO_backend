<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Service;

final class PageResponseBuffer
{
    private const MAX_HEADER_BYTES = 32 * 1024;

    private const MAX_BODY_BYTES = 512 * 1024;

    private int $headerBytes = 0;

    private bool $headersComplete = false;

    /** @var array<string, string> */
    private array $headers = [];

    private string $body = '';

    public function appendHeader(string $line): int
    {
        $length = strlen($line);
        $this->headerBytes += $length;
        if ($this->headerBytes > self::MAX_HEADER_BYTES) {
            return 0;
        }

        if (str_starts_with($line, 'HTTP/')) {
            $this->headers = [];
            $this->headersComplete = false;
        } elseif ($line === "\r\n" || $line === "\n") {
            $this->headersComplete = true;
        } elseif (! $this->headersComplete) {
            if ($line[0] === ' ' || $line[0] === "\t") {
                return 0;
            }
            [$name, $value] = array_pad(explode(':', $line, 2), 2, '');
            $name = strtolower($name);
            if (in_array($name, ['location', 'content-type', 'content-encoding'], true)) {
                if (isset($this->headers[$name])) {
                    return 0;
                }
                $this->headers[$name] = trim($value, " \t\r\n");
            }
        }

        return $length;
    }

    public function appendBody(string $chunk): int
    {
        $length = strlen($chunk);
        if (strlen($this->body) + $length > self::MAX_BODY_BYTES) {
            return 0;
        }

        $this->body .= $chunk;

        return $length;
    }

    public function response(int $status): ?PageResponse
    {
        if (strtolower($this->headers['content-encoding'] ?? 'identity') !== 'identity') {
            return null;
        }

        return new PageResponse($status, $this->headers, $this->body);
    }
}
