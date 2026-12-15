<?php

declare(strict_types=1);

namespace Src\OpenGraphImage\Infrastructure\Query\GetOpenGraphImage;

use Src\OpenGraphImage\Application\Service\OpenGraphImageServiceInterface;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInputPort;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInterface;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageOutput;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageOutputPort;

final readonly class GetOpenGraphImage implements GetOpenGraphImageInterface
{
    public function __construct(private OpenGraphImageServiceInterface $service) {}

    public function execute(GetOpenGraphImageInputPort $input): GetOpenGraphImageOutputPort
    {
        return new GetOpenGraphImageOutput($this->service->findImageUrl($input->url()));
    }
}
