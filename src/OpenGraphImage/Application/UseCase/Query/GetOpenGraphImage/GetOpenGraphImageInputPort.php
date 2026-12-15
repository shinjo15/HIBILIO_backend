<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage;

use Src\OpenGraphImage\Application\HttpUrl;

interface GetOpenGraphImageInputPort
{
    public function url(): HttpUrl;
}
