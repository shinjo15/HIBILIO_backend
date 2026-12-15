<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure;

use Src\OpenGraphImage\Application\HttpUrl;

interface PageNetworkInterface
{
    /** @return list<string> */
    public function resolve(string $host, int $deadline): array;

    public function get(HttpUrl $url, string $ip, int $deadline): ?PageResponse;
}
