<?php

declare(strict_types=1);

namespace Tests\Support {
    use PHPUnit\Framework\Assert;
    use Symfony\Component\Process\Exception\RuntimeException;
    use Symfony\Component\Process\Process;

    final class OpenGraphImageNetwork
    {
        public static int $now = 1_000_000_000;

        /** @var list<array{string, list<string>|null, int?}> */
        public static array $dns = [];

        /** @var list<float> */
        public static array $dnsTimeouts = [];

        /** @var list<array{int, list<string>, list<string>, int?}|null> */
        public static array $responses = [];

        /** @var list<array<int, mixed>> */
        public static array $requests = [];

        public static function install(array $dns, array $responses): void
        {
            // Loaded only in isolated PHPUnit processes, before the real Process is used.
            Assert::assertFalse(class_exists(Process::class, false));
            class_alias(self::class, Process::class);
            self::$dns = $dns;
            self::$responses = $responses;
        }

        private array $addresses;

        public function __construct(private array $command, private float $timeout) {}

        public function run(): int
        {
            Assert::assertNotEmpty(self::$dns, 'Unexpected DNS lookup.');
            [$host, $addresses] = $lookup = array_shift(self::$dns);
            Assert::assertSame(['-r', '--', $host.'.'], [$this->command[1], $this->command[3], $this->command[4]]);
            self::$dnsTimeouts[] = $this->timeout;
            self::$now += $lookup[2] ?? 0;
            if ($addresses === null) {
                throw new RuntimeException('Fixture DNS process failed.');
            }
            $this->addresses = $addresses;

            return 0;
        }

        public function getOutput(): string
        {
            return json_encode($this->addresses, JSON_THROW_ON_ERROR);
        }
    }
}

namespace Src\OpenGraphImage\Infrastructure\Service {
    use PHPUnit\Framework\Assert;
    use stdClass;
    use Tests\Support\OpenGraphImageNetwork;

    function hrtime(bool $asNumber): int
    {
        return OpenGraphImageNetwork::$now;
    }

    function curl_init(): stdClass
    {
        return new stdClass;
    }

    function curl_setopt_array(stdClass $handle, array $options): bool
    {
        $handle->options = $options;
        OpenGraphImageNetwork::$requests[] = $options;

        return true;
    }

    function curl_exec(stdClass $handle): bool
    {
        Assert::assertNotEmpty(OpenGraphImageNetwork::$responses, 'Unexpected HTTP request.');
        $response = array_shift(OpenGraphImageNetwork::$responses);
        if ($response === null) {
            return false;
        }

        [$handle->status, $headers, $chunks] = $response;
        foreach ([CURLOPT_HEADERFUNCTION => $headers, CURLOPT_WRITEFUNCTION => $chunks] as $option => $parts) {
            foreach ($parts as $part) {
                if (strlen($part) !== $handle->options[$option]($handle, $part)) {
                    return false;
                }
            }
        }
        OpenGraphImageNetwork::$now += $response[3] ?? 0;

        return true;
    }

    function curl_getinfo(stdClass $handle, int $option): int
    {
        Assert::assertSame(CURLINFO_RESPONSE_CODE, $option);

        return $handle->status;
    }
}
