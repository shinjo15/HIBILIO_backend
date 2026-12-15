<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Service;

use Src\OpenGraphImage\Application\HttpUrl;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

final class PageNetwork implements PageNetworkInterface
{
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

    public function resolve(string $host, int $deadline): array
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

    public function get(HttpUrl $url, string $ip, int $deadline): ?PageResponse
    {
        $remainingMs = (int) floor(($deadline - hrtime(true)) / 1_000_000);
        if ($remainingMs <= 0) {
            return null;
        }

        $buffer = new PageResponseBuffer;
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
            CURLOPT_HEADERFUNCTION => static fn ($handle, string $line): int => $buffer->appendHeader($line),
            CURLOPT_WRITEFUNCTION => static fn ($handle, string $chunk): int => $buffer->appendBody($chunk),
        ];

        if (! filter_var($url->host, FILTER_VALIDATE_IP)) {
            $address = str_contains($ip, ':') ? '['.$ip.']' : $ip;
            $options[CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $url->host, $url->port, $address)];
        }

        if ($curl === false || ! curl_setopt_array($curl, $options) || curl_exec($curl) === false) {
            return null;
        }

        return $buffer->response((int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE));
    }
}
