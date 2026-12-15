<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage;

use Src\OpenGraphImage\Application\HttpUrl;

final readonly class GetOpenGraphImageInput implements GetOpenGraphImageInputPort
{
    public function __construct(private HttpUrl $url) {}

    public function url(): HttpUrl
    {
        return $this->url;
    }
}
