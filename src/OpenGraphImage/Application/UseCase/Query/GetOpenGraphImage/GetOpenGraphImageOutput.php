<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage;

final readonly class GetOpenGraphImageOutput implements GetOpenGraphImageOutputPort
{
    public function __construct(private ?string $imageUrl) {}

    public function imageUrl(): ?string
    {
        return $this->imageUrl;
    }
}
