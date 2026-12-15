<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Service;

use Src\OpenGraphImage\Application\HttpUrl;

final readonly class PublicPage
{
    public function __construct(public HttpUrl $url, public string $body) {}
}
