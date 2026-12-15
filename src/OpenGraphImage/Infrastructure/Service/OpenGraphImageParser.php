<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Service;

use Dom\HTMLDocument;
use Src\OpenGraphImage\Application\HttpUrl;

final class OpenGraphImageParser
{
    public function extractImage(PublicPage $page): ?HttpUrl
    {
        $html = HTMLDocument::createFromString($page->body, LIBXML_NOERROR);
        foreach ($html->querySelectorAll('head meta[property]') as $meta) {
            if (strtolower($meta->getAttribute('property')) !== 'og:image') {
                continue;
            }

            return HttpUrlReference::resolve($page->url, trim($meta->getAttribute('content') ?? '', " \t\r\n\f"));
        }

        return null;
    }
}
