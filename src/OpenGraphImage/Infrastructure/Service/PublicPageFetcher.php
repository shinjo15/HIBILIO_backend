<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Service;

use Src\OpenGraphImage\Application\HttpUrl;

final readonly class PublicPageFetcher
{
    private const MAX_REDIRECTS = 3;

    public function __construct(private PageNetworkInterface $network) {}

    public function fetch(HttpUrl $url, int $deadline): ?PublicPage
    {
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
                $mediaType = strtolower(trim(explode(';', $response->headers['content-type'] ?? '', 2)[0]));
                if ($response->status < 200 || $response->status >= 300 || $mediaType !== 'text/html' || $response->body === '') {
                    return null;
                }

                return new PublicPage($url, $response->body);
            }

            $url = HttpUrlReference::resolve($url, $response->headers['location'] ?? '');
            if ($url === null) {
                return null;
            }
        }

        return null;
    }

    public function isPublicUrl(HttpUrl $url, int $deadline): bool
    {
        return $this->resolvePublicAddress($url, $deadline) !== null;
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
