<?php

declare(strict_types=1);

namespace Tests\Unit\OpenGraphImage\Infrastructure\Service;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Src\OpenGraphImage\Infrastructure\Service\OpenGraphImageService;
use Tests\Support\OpenGraphImageNetwork;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class OpenGraphImageServiceTest extends TestCase
{
    private const PAGE = 'https://page.example/article';

    private const PAGE_DNS = ['page.example', ['93.184.216.34']];

    private const IMAGE_DNS = ['image.example', ['1.1.1.1']];

    private const IMAGE_URL = 'https://image.example/cover.jpg';

    private const IMAGE_HTML = '<meta property="og:image" content="//image.example/cover.jpg">';

    private const HTML_HEADERS = ["Content-Type: text/html\r\n", "\r\n"];

    #[TestWith(['/article'])]
    #[TestWith(['https://page.example:8443/article'])]
    #[TestWith(['https://page.example/article%'])]
    public function test_throws_for_an_invalid_input_url_before_using_the_network(string $url): void
    {
        OpenGraphImageNetwork::install([], []);

        $this->expectException(InvalidArgumentException::class);
        (new OpenGraphImageService)->findImageUrl($url);
    }

    #[TestWith(['1.1.1.1', self::IMAGE_URL])]
    #[TestWith(['10.0.0.1', null])]
    public function test_returns_only_an_image_url_that_passes_the_public_address_policy(string $imageAddress, ?string $imageUrl): void
    {
        self::assertSame($imageUrl, $this->findImage(
            [['page.example', ['93.184.216.34'], 1_500_000_000], ['image.example', [$imageAddress]]],
            [[200, self::HTML_HEADERS, [self::IMAGE_HTML], 2_000_000_000]],
        ));

        self::assertSame([2.0, 1.5], OpenGraphImageNetwork::$dnsTimeouts);
        [$options] = OpenGraphImageNetwork::$requests;
        self::assertSame(self::PAGE, $options[CURLOPT_URL]);
        self::assertSame(['page.example:443:93.184.216.34'], $options[CURLOPT_RESOLVE]);
        self::assertSame(3500, $options[CURLOPT_TIMEOUT_MS]);
        self::assertSame(1500, $options[CURLOPT_CONNECTTIMEOUT_MS]);
        self::assertSame('http,https', $options[CURLOPT_PROTOCOLS_STR]);
        self::assertFalse($options[CURLOPT_FOLLOWLOCATION]);
        self::assertSame('', $options[CURLOPT_PROXY]);
        self::assertSame(CURL_NETRC_IGNORED, $options[CURLOPT_NETRC]);
        self::assertSame(CURLAUTH_NONE, $options[CURLOPT_HTTPAUTH]);
        self::assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        self::assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
        self::assertFalse($options[CURLOPT_HTTP_CONTENT_DECODING]);
    }

    public function test_uses_the_final_redirect_header_and_resolves_the_image_without_fetching_it(): void
    {
        $redirect = ['another.example', ['2606:4700::1111', '1.1.1.1']];
        self::assertSame('https://another.example/cover.jpg?x=1&y=2', $this->findImage(
            [self::PAGE_DNS, $redirect, $redirect],
            [
                [302, ["HTTP/1.1 103 Early Hints\r\n", "Location: /unrelated\r\n", "\r\n", "HTTP/1.1 302 Found\r\n", "Location: https://another.example/articles/new\r\n", "\r\n", "Location: /trailer\r\n"], []],
                [200, ["Content-Type: text/html; charset=UTF-8\r\n", "\r\n"], ['<meta property="og:image" content="../cover.jpg?x=1&amp;y=2">']],
            ],
        ));
        self::assertSame([self::PAGE, 'https://another.example/articles/new'], array_column(OpenGraphImageNetwork::$requests, CURLOPT_URL));
        self::assertSame(['another.example:443:[2606:4700::1111]'], OpenGraphImageNetwork::$requests[1][CURLOPT_RESOLVE]);
    }

    #[TestWith([null, ''])]
    #[TestWith([403, self::IMAGE_HTML])]
    #[TestWith([200, '<title>No image</title>'])]
    public function test_returns_null_when_the_page_does_not_supply_an_image(?int $status, string $html): void
    {
        self::assertNull($this->findImage([self::PAGE_DNS], [$status === null ? null : [$status, self::HTML_HEADERS, [$html]]]));
    }

    #[TestWith(['127.0.0.1'])]
    #[TestWith(['10.0.0.1'])]
    #[TestWith(['169.254.1.1'])]
    #[TestWith(['224.0.0.1'])]
    #[TestWith(['ff02::1'])]
    #[TestWith(['64:ff9b::1'])]
    #[TestWith(['::ffff:8.8.8.8'])]
    #[TestWith(['2002::1'])]
    public function test_rejects_the_entire_dns_result_when_one_address_is_not_public(string $address): void
    {
        self::assertNull($this->findImage([['page.example', ['93.184.216.34', $address]]], []));
    }

    public function test_does_not_follow_a_redirect_to_a_non_public_address(): void
    {
        self::assertNull($this->findImage(
            [self::PAGE_DNS, ['restricted.example', ['10.0.0.1']]],
            [[302, ["Location: https://restricted.example/article\r\n", "\r\n"], []]],
        ));
    }

    #[TestWith(['//image.example:8443/cover.jpg'])]
    #[TestWith(['/cover.jpg%'])]
    public function test_returns_null_for_a_malformed_redirect_url(string $reference): void
    {
        self::assertNull($this->findImage([self::PAGE_DNS], [[302, ["Location: $reference\r\n", "\r\n"], []]]));
    }

    #[TestWith(['//image.example:8443/cover.jpg'])]
    #[TestWith(['/cover.jpg%'])]
    public function test_returns_null_for_a_malformed_image_url(string $reference): void
    {
        $html = '<meta property="og:image" content="'.$reference.'">';

        self::assertNull($this->findImage([self::PAGE_DNS], [[200, self::HTML_HEADERS, [$html]]]));
    }

    public function test_stops_after_three_redirects(): void
    {
        self::assertNull($this->findImage(
            array_fill(0, 4, self::PAGE_DNS),
            array_fill(0, 4, [302, ["Location: /next\r\n", "\r\n"], []]),
        ));
        self::assertSame([self::PAGE, ...array_fill(0, 3, 'https://page.example/next')], array_column(OpenGraphImageNetwork::$requests, CURLOPT_URL));
    }

    public function test_returns_null_when_the_dns_process_fails(): void
    {
        self::assertNull($this->findImage([['page.example', null]], []));
    }

    public function test_does_not_resolve_the_image_after_the_shared_deadline(): void
    {
        self::assertNull($this->findImage(
            [self::PAGE_DNS],
            [[200, self::HTML_HEADERS, [self::IMAGE_HTML], 5_000_000_000]],
        ));
    }

    #[TestWith([0, self::IMAGE_URL])]
    #[TestWith([1, null])]
    public function test_caps_cumulative_header_bytes_across_response_blocks(int $extraBytes, ?string $imageUrl): void
    {
        $early = ["HTTP/1.1 103 Early Hints\r\n", ...array_fill(0, 31, 'X-Fixture: '.str_repeat('a', 1000)."\r\n"), "\r\n"];
        $final = ["HTTP/1.1 200 OK\r\n", self::HTML_HEADERS[0]];
        $filler = 32 * 1024 - strlen(implode('', [...$early, ...$final, "X-Fixture: \r\n", "\r\n"]));
        $headers = [...$early, ...$final, 'X-Fixture: '.str_repeat('a', $filler + $extraBytes)."\r\n", "\r\n"];

        self::assertSame($imageUrl, $this->findImage(
            $imageUrl === null ? [self::PAGE_DNS] : [self::PAGE_DNS, self::IMAGE_DNS],
            [[200, $headers, [self::IMAGE_HTML]]],
        ));
    }

    #[TestWith([0, self::IMAGE_URL])]
    #[TestWith([1, null])]
    public function test_caps_cumulative_body_bytes(int $extraBytes, ?string $imageUrl): void
    {
        $chunks = [str_pad(self::IMAGE_HTML, 256 * 1024), str_repeat(' ', 256 * 1024), str_repeat(' ', $extraBytes)];

        self::assertSame($imageUrl, $this->findImage(
            $imageUrl === null ? [self::PAGE_DNS] : [self::PAGE_DNS, self::IMAGE_DNS],
            [[200, self::HTML_HEADERS, $chunks]],
        ));
    }

    public function test_rejects_duplicate_location_headers_regardless_of_case(): void
    {
        self::assertNull($this->findImage(
            [self::PAGE_DNS],
            [[302, ["HTTP/1.1 302 Found\r\n", "Location: /next\r\n", "LOCATION: /another\r\n", "\r\n"], []]],
        ));
    }

    #[TestWith(["Content-Encoding: gzip\r\n"])]
    #[TestWith(["\tcontinued\r\n"])]
    public function test_rejects_encoded_responses_and_folded_headers(string $header): void
    {
        self::assertNull($this->findImage([self::PAGE_DNS], [[200, [self::HTML_HEADERS[0], $header, "\r\n"], [self::IMAGE_HTML]]]));
    }

    private function findImage(array $dns, array $responses): ?string
    {
        OpenGraphImageNetwork::install($dns, $responses);

        $image = (new OpenGraphImageService)->findImageUrl(self::PAGE);

        self::assertSame([], OpenGraphImageNetwork::$dns, 'Expected DNS lookups were not performed.');
        self::assertSame([], OpenGraphImageNetwork::$responses, 'Expected HTTP requests were not performed.');

        return $image;
    }
}
