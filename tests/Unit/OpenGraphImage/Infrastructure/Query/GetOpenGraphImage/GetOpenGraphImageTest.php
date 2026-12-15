<?php

declare(strict_types=1);

namespace Tests\Unit\OpenGraphImage\Infrastructure\Query\GetOpenGraphImage;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Src\OpenGraphImage\Application\HttpUrl;
use Src\OpenGraphImage\Application\Service\OpenGraphImageServiceInterface;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInput;
use Src\OpenGraphImage\Infrastructure\Query\GetOpenGraphImage\GetOpenGraphImage;

final class GetOpenGraphImageTest extends TestCase
{
    #[TestWith(['https://image.example/cover.jpg'])]
    #[TestWith([null])]
    public function test_passes_the_input_url_to_the_service_and_returns_its_result(?string $imageUrl): void
    {
        $url = HttpUrl::parse('https://page.example/article');
        $this->assertNotNull($url);
        $service = $this->createMock(OpenGraphImageServiceInterface::class);
        $service->expects($this->once())->method('findImageUrl')->with($this->identicalTo($url))->willReturn($imageUrl);

        $output = (new GetOpenGraphImage($service))->execute(new GetOpenGraphImageInput($url));

        $this->assertSame($imageUrl, $output->imageUrl());
    }
}
