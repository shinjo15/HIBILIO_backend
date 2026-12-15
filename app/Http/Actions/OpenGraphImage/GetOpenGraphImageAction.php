<?php

declare(strict_types=1);

namespace App\Http\Actions\OpenGraphImage;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Src\OpenGraphImage\Application\HttpUrl;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInput;
use Src\OpenGraphImage\Application\UseCase\Query\GetOpenGraphImage\GetOpenGraphImageInterface;
use Src\Shared\Application\Service\AuthServiceInterface;

final readonly class GetOpenGraphImageAction
{
    public function __construct(private AuthServiceInterface $authService, private GetOpenGraphImageInterface $query) {}

    public function __invoke(Request $request): JsonResponse
    {
        $accountIdentifier = $this->authService->accountIdentifier();
        if ($accountIdentifier === null) {
            return new JsonResponse([], 401);
        }

        $rateLimitKey = 'open-graph-image:'.$accountIdentifier;
        if (RateLimiter::tooManyAttempts($rateLimitKey, 10) || RateLimiter::hit($rateLimitKey, 60) > 10) {
            return new JsonResponse([], 429, ['Retry-After' => RateLimiter::availableIn($rateLimitKey)]);
        }

        $input = $request->isJson() ? $request->json('url') : null;
        $url = is_string($input) ? HttpUrl::parse($input) : null;
        if ($url === null) {
            throw ValidationException::withMessages(['url' => __('validation.url', ['attribute' => 'url'])]);
        }

        $output = $this->query->execute(new GetOpenGraphImageInput($url));

        return new JsonResponse(['image_url' => $output->imageUrl()], 200, ['Cache-Control' => 'no-store']);
    }
}
