<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\Service;

use Src\OpenGraphImage\Application\HttpUrl;

interface OpenGraphImageServiceInterface
{
    public function findImageUrl(HttpUrl $url): ?string;
}
