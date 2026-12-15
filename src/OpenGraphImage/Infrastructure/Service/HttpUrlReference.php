<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Service;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Src\OpenGraphImage\Application\HttpUrl;

final class HttpUrlReference
{
    public static function resolve(HttpUrl $base, string $reference): ?HttpUrl
    {
        if (! HttpUrl::isValidReference($reference) || $reference[0] === '#') {
            return null;
        }
        if (str_starts_with($reference, '//')) {
            return HttpUrl::parse(explode(':', $base->value, 2)[0].':'.$reference);
        }
        if (preg_match('/\A[^\/?#]*:/', $reference)) {
            return HttpUrl::parse($reference);
        }

        return HttpUrl::parse((string) UriResolver::resolve(new Uri($base->value), new Uri($reference)));
    }
}
