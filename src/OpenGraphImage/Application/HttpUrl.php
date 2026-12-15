<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application;

final readonly class HttpUrl
{
    private function __construct(public string $value, public string $host, public int $port) {}

    public static function parse(string $url): ?self
    {
        if (! self::isValidReference($url) || ! preg_match('~\A(https?)://([^/?#]+)(.*)\z~i', $url, $parts)) {
            return null;
        }

        [, $scheme, $authority, $suffix] = $parts;
        $scheme = strtolower($scheme);
        $port = $scheme === 'https' ? 443 : 80;
        if (! preg_match('~\A(\[[0-9a-f:.]+\]|[a-z0-9.-]+)(?::([0-9]+))?\z~i', $authority, $parts)
            || (isset($parts[2]) && $parts[2] !== (string) $port)) {
            return null;
        }

        $authorityHost = strtolower($parts[1]);
        $host = trim($authorityHost, '[]');
        if ($authorityHost[0] === '[') {
            if (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return null;
            }
        } elseif (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $host = rtrim($host, '.');
            if (strlen($host) > 253 || ! preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?\z/', $host)
                || ! in_array($authorityHost, [$host, $host.'.'], true)) {
                return null;
            }
            $authorityHost = $host;
        }

        return new self($scheme.'://'.$authorityHost.$suffix, $host, $port);
    }

    public static function isValidReference(string $reference): bool
    {
        return $reference !== '' && strlen($reference) <= 2048
            && preg_match("~\\A[a-z0-9._:/?\\#\\[\\]@!$&'()*+,;=%\\~-]+\\z~i", $reference) === 1
            && ! preg_match('/%(?![0-9a-f]{2})/i', $reference);
    }
}
