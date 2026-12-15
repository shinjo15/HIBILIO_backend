<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage;

final readonly class GetOpenGraphImageInput implements GetOpenGraphImageInputPort
{
    public function __construct(private string $url) {}

    public function url(): string
    {
        return $this->url;
    }
}
