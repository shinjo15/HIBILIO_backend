<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\Service;

use InvalidArgumentException;

interface OpenGraphImageServiceInterface
{
    /**
     * Returns null if the destination is disallowed or no image can be obtained.
     *
     * @throws InvalidArgumentException Only if the supplied URL has an invalid HTTP(S) format.
     */
    public function findImageUrl(string $url): ?string;
}
