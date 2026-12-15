<?php

declare(strict_types=1);

namespace App\Http\Actions\OpenGraphImage;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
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

        $url = $request->isJson() ? $request->json('url') : null;
        if (! is_string($url)) {
            throw $this->invalidUrl();
        }

        $input = new GetOpenGraphImageInput($url);
        try {
            $output = $this->query->execute($input);
        } catch (InvalidArgumentException) {
            throw $this->invalidUrl();
        }

        return new JsonResponse(['image_url' => $output->imageUrl()], 200, ['Cache-Control' => 'no-store']);
    }

    private function invalidUrl(): ValidationException
    {
        return ValidationException::withMessages(['url' => __('validation.url', ['attribute' => 'url'])]);
    }
}
