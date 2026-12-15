<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Service;

use Dom\HTMLDocument;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Src\OpenGraphImage\Application\HttpUrl;
use Src\OpenGraphImage\Application\Service\OpenGraphImageServiceInterface;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

final readonly class OpenGraphImageService implements OpenGraphImageServiceInterface
{
    private const MAX_REDIRECTS = 3;

    private const TIME_BUDGET_NS = 5_000_000_000;

    private const MAX_HEADER_BYTES = 32 * 1024;

    private const MAX_BODY_BYTES = 512 * 1024;

    private const DNS_QUERY = <<<'PHP'
        $records = @dns_get_record($argv[1], DNS_A | DNS_AAAA);
        if ($records === false) {
            exit(1);
        }
        $addresses = [];
        foreach ($records as $record) {
            if (isset($record['ip'])) {
                $addresses[] = $record['ip'];
            } elseif (isset($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }
        echo json_encode($addresses);
        PHP;

    public function findImageUrl(HttpUrl $url): ?string
    {
        $deadline = hrtime(true) + self::TIME_BUDGET_NS;

        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            $address = $this->resolvePublicAddress($url, $deadline);
            if ($address === null) {
                return null;
            }

            $response = $this->fetchPage($url, $address, $deadline);
            if ($response === null || hrtime(true) >= $deadline) {
                return null;
            }

            if (! in_array($response['status'], [301, 302, 303, 307, 308], true)) {
                return $this->extractImage($response, $url, $deadline);
            }

            $url = $this->resolveReference($url, $response['headers']['location'] ?? '');
            if ($url === null) {
                return null;
            }
        }

        return null;
    }

    /** @param array{status: int, headers: array<string, string>, body: string} $response */
    private function extractImage(array $response, HttpUrl $page, int $deadline): ?string
    {
        $mediaType = strtolower(trim(explode(';', $response['headers']['content-type'] ?? '', 2)[0]));
        if ($response['status'] < 200 || $response['status'] >= 300 || $mediaType !== 'text/html' || $response['body'] === '') {
            return null;
        }

        $html = HTMLDocument::createFromString($response['body'], LIBXML_NOERROR);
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

        $addresses = filter_var($url->host, FILTER_VALIDATE_IP) ? [$url->host] : $this->lookupAddresses($url->host, $deadline);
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

    /** @return list<string> */
    private function lookupAddresses(string $host, int $deadline): array
    {
        $timeLeft = min(2.0, ($deadline - hrtime(true)) / 1_000_000_000);
        $php = (new PhpExecutableFinder)->find(false);
        if ($timeLeft <= 0 || $php === false || ! function_exists('proc_open')) {
            return [];
        }

        // Native DNS lookup is blocking; run it with a separately enforced deadline.
        $process = new Process([$php, '-r', self::DNS_QUERY, '--', $host.'.'], timeout: $timeLeft);
        try {
            if ($process->run() !== 0) {
                return [];
            }
        } catch (ExceptionInterface) {
            return [];
        }

        return json_decode($process->getOutput(), true) ?? [];
    }

    /** @return array{status: int, headers: array<string, string>, body: string}|null */
    private function fetchPage(HttpUrl $url, string $ip, int $deadline): ?array
    {
        $remainingMs = (int) floor(($deadline - hrtime(true)) / 1_000_000);
        if ($remainingMs <= 0) {
            return null;
        }

        $headerBytes = 0;
        $headersComplete = false;
        $headers = [];
        $body = '';
        $curl = curl_init();
        $options = [
            CURLOPT_URL => $url->value,
            CURLOPT_PROTOCOLS_STR => 'http,https',
            CURLOPT_HTTPGET => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_NETRC => CURL_NETRC_IGNORED,
            CURLOPT_HTTPAUTH => CURLAUTH_NONE,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT_MS => min(1500, $remainingMs),
            CURLOPT_TIMEOUT_MS => $remainingMs,
            CURLOPT_NOSIGNAL => true,
            CURLOPT_HTTP_CONTENT_DECODING => false,
            CURLOPT_HTTPHEADER => ['Accept: text/html', 'Accept-Encoding: identity'],
            CURLOPT_HEADERFUNCTION => function ($handle, string $line) use (&$headers, &$headerBytes, &$headersComplete): int {
                return $this->collectHeader($line, $headers, $headerBytes, $headersComplete);
            },
            CURLOPT_WRITEFUNCTION => function ($handle, string $chunk) use (&$body): int {
                return $this->collectBody($chunk, $body);
            },
        ];

        if (! filter_var($url->host, FILTER_VALIDATE_IP)) {
            $address = str_contains($ip, ':') ? '['.$ip.']' : $ip;
            $options[CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $url->host, $url->port, $address)];
        }

        if ($curl === false || ! curl_setopt_array($curl, $options) || curl_exec($curl) === false) {
            return null;
        }
        if (strtolower($headers['content-encoding'] ?? 'identity') !== 'identity') {
            return null;
        }

        return ['status' => (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'headers' => $headers, 'body' => $body];
    }

    /** @param array<string, string> $headers */
    private function collectHeader(string $line, array &$headers, int &$headerBytes, bool &$headersComplete): int
    {
        $length = strlen($line);
        $headerBytes += $length;
        if ($headerBytes > self::MAX_HEADER_BYTES) {
            return 0;
        }

        if (str_starts_with($line, 'HTTP/')) {
            $headers = [];
            $headersComplete = false;
        } elseif ($line === "\r\n" || $line === "\n") {
            $headersComplete = true;
        } elseif (! $headersComplete) {
            if ($line[0] === ' ' || $line[0] === "\t") {
                return 0;
            }
            [$name, $value] = array_pad(explode(':', $line, 2), 2, '');
            $name = strtolower($name);
            if (in_array($name, ['location', 'content-type', 'content-encoding'], true)) {
                if (isset($headers[$name])) {
                    return 0;
                }
                $headers[$name] = trim($value, " \t\r\n");
            }
        }

        return $length;
    }

    private function collectBody(string $chunk, string &$body): int
    {
        $length = strlen($chunk);
        if (strlen($body) + $length > self::MAX_BODY_BYTES) {
            return 0;
        }

        $body .= $chunk;

        return $length;
    }
}
