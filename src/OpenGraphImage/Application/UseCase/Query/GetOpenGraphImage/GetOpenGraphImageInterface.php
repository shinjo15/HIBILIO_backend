<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage;

interface GetOpenGraphImageInterface
{
    public function execute(GetOpenGraphImageInputPort $input): GetOpenGraphImageOutputPort;
}
