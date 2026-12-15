<?php

declare(strict_types=1);

namespace Tests\Unit\OpenGraphImage\Infrastructure\Service;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Src\OpenGraphImage\Application\HttpUrl;
use Src\OpenGraphImage\Infrastructure\Http\PageNetwork;
use Src\OpenGraphImage\Infrastructure\Http\PageResponse;
use Src\OpenGraphImage\Infrastructure\Service\OpenGraphImageService;

final class OpenGraphImageServiceTest extends TestCase
{
    #[TestWith(['1.1.1.1', 'https://image.example/cover.jpg'])]
    #[TestWith(['10.0.0.1', null])]
    public function test_returns_only_an_image_url_that_passes_the_public_address_policy(string $imageAddress, ?string $imageUrl): void
    {
        $url = HttpUrl::parse('https://page.example/article');
        $this->assertNotNull($url);
        $network = $this->createMock(PageNetwork::class);
        $deadline = null;
        $network->expects($this->exactly(2))->method('resolve')->willReturnCallback(
            function (string $host, int $lookupDeadline) use (&$deadline, $imageAddress): array {
                if ($deadline === null) {
                    $this->assertSame('page.example', $host);
                    $deadline = $lookupDeadline;

                    return ['93.184.216.34'];
                }

                $this->assertSame('image.example', $host);
                $this->assertSame($deadline, $lookupDeadline);

                return [$imageAddress];
            },
        );
        $network->expects($this->once())->method('get')->willReturnCallback(
            function (HttpUrl $page, string $ip, int $requestDeadline) use ($url, &$deadline): PageResponse {
                $this->assertSame($url, $page);
                $this->assertSame('93.184.216.34', $ip);
                $this->assertSame($deadline, $requestDeadline);

                return new PageResponse(200, ['content-type' => 'text/html'], '<meta property="og:image" content="//image.example/cover.jpg">');
            },
        );

        $this->assertSame($imageUrl, (new OpenGraphImageService($network))->findImageUrl($url));
    }
}
