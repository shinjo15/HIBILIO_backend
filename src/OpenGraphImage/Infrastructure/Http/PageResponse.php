<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Http;

final readonly class PageResponse
{
    /** @param array<string, string> $headers */
    public function __construct(public int $status, public array $headers, public string $body) {}
}
