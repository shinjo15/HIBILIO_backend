<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Service;

use Src\OpenGraphImage\Application\HttpUrl;
use Src\OpenGraphImage\Application\Service\OpenGraphImageServiceInterface;

final readonly class OpenGraphImageService implements OpenGraphImageServiceInterface
{
    private const TIME_BUDGET_NS = 5_000_000_000;

    public function __construct(private PublicPageFetcher $fetcher, private OpenGraphImageParser $parser) {}

    public function findImageUrl(HttpUrl $url): ?string
    {
        $deadline = hrtime(true) + self::TIME_BUDGET_NS;
        $page = $this->fetcher->fetch($url, $deadline);
        if ($page === null) {
            return null;
        }

        $image = $this->parser->extractImage($page);

        return $image !== null && $this->fetcher->isPublicUrl($image, $deadline) ? $image->value : null;
    }
}
