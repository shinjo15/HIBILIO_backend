<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage;

interface GetOpenGraphImageOutputPort
{
    public function imageUrl(): ?string;
}
