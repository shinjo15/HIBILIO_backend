<?php

declare(strict_types=1);

namespace App\Http\Actions\OpenGraphImage;

use App\Http\Requests\OpenGraphImage\GetOpenGraphImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInterface;

final readonly class GetOpenGraphImageAction
{
    public function __construct(private GetOpenGraphImageInterface $query) {}

    public function __invoke(GetOpenGraphImageRequest $request): JsonResponse
    {
        try {
            $output = $this->query->execute($request->toInput());
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['url' => __('validation.url', ['attribute' => 'url'])]);
        }

        return new JsonResponse(['image_url' => $output->imageUrl()], 200, ['Cache-Control' => 'no-store']);
    }
}
