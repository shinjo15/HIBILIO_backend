<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure;

use Dom\HTMLDocument;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Src\OpenGraphImage\Application\HttpUrl;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInputPort;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInterface;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageOutput;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageOutputPort;

final readonly class GetOpenGraphImage implements GetOpenGraphImageInterface
{
    private const MAX_REDIRECTS = 3;

    private const TIME_BUDGET_NS = 5_000_000_000;

    public function __construct(private PageNetworkInterface $network) {}

    public function execute(GetOpenGraphImageInputPort $input): GetOpenGraphImageOutputPort
    {
        return new GetOpenGraphImageOutput($this->findImageUrl($input->url()));
    }

    private function findImageUrl(HttpUrl $url): ?string
    {
        $deadline = hrtime(true) + self::TIME_BUDGET_NS;

        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            $address = $this->resolvePublicAddress($url, $deadline);
            if ($address === null) {
                return null;
            }

            $response = $this->network->get($url, $address, $deadline);
            if ($response === null || hrtime(true) >= $deadline) {
                return null;
            }

            if (! in_array($response->status, [301, 302, 303, 307, 308], true)) {
                return $this->extractImage($response, $url, $deadline);
            }

            $url = $this->resolveReference($url, $response->headers['location'] ?? '');
            if ($url === null) {
                return null;
            }
        }

        return null;
    }

    private function extractImage(PageResponse $response, HttpUrl $page, int $deadline): ?string
    {
        $mediaType = strtolower(trim(explode(';', $response->headers['content-type'] ?? '', 2)[0]));
        if ($response->status < 200 || $response->status >= 300 || $mediaType !== 'text/html' || $response->body === '') {
            return null;
        }

        $html = HTMLDocument::createFromString($response->body, LIBXML_NOERROR);
        foreach ($html->querySelectorAll('head meta[property]') as $meta) {
            if (strtolower($meta->getAttribute('property')) !== 'og:image') {
                continue;
            }

            $image = $this->resolveReference($page, trim($meta->getAttribute('content') ?? '', " \t\r\n\f"));

            return $image !== null && $this->resolvePublicAddress($image, $deadline) !== null ? $image->value : null;
        }

        return null;
    }

    private function resolveReference(HttpUrl $base, string $reference): ?HttpUrl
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

    private function resolvePublicAddress(HttpUrl $url, int $deadline): ?string
    {
        if (hrtime(true) >= $deadline || str_ends_with($url->host, '.localhost') || str_ends_with($url->host, '.local')) {
            return null;
        }

        $addresses = filter_var($url->host, FILTER_VALIDATE_IP) ? [$url->host] : $this->network->resolve($url->host, $deadline);
        foreach ($addresses as $address) {
            if (! $this->isPublicAddress($address)) {
                return null;
            }
        }

        return hrtime(true) >= $deadline ? null : ($addresses[0] ?? null);
    }

    private function isPublicAddress(string $address): bool
    {
        if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
            return false;
        }

        $bytes = inet_pton($address);
        $first = ord($bytes[0]);
        if (strlen($bytes) === 4) {
            return $first < 224;
        }

        $second = ord($bytes[1]);
        $third = ord($bytes[2]);

        // Only global unicast space, excluding protocol assignments and 6to4.
        return ($first & 0xE0) === 0x20
            && substr($bytes, 0, 2) !== "\x20\x02"
            && ! ($first === 0x20 && $second === 0x01 && $third < 2)
            && ! ($first === 0x3F && $second === 0xFF && $third < 16);
    }
}
