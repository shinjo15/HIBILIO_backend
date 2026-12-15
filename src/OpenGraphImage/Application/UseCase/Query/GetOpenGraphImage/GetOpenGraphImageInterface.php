<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage;

use InvalidArgumentException;

interface GetOpenGraphImageInterface
{
    /** @throws InvalidArgumentException Only if the supplied URL has an invalid HTTP(S) format. */
    public function execute(GetOpenGraphImageInputPort $input): GetOpenGraphImageOutputPort;
}
