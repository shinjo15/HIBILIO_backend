<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage;

interface GetOpenGraphImageInputPort
{
    public function url(): string;
}
