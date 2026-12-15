<?php

declare(strict_types=1);

namespace Tests\Feature\OpenGraphImage\Presentation;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use Src\OpenGraphImage\Application\Service\OpenGraphImageServiceInterface;
use Tests\TestCase;

final class GetOpenGraphImageActionTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = '11111111-1111-4111-8111-111111111111';

    public function test_requires_an_authenticated_account(): void
    {
        $this->postJson('/api/open-graph-image', ['url' => 'https://page.example/article'])
            ->assertUnauthorized();
    }

    #[TestWith([[]])]
    #[TestWith([['url' => 123]])]
    #[TestWith([['url' => '/article']])]
    #[TestWith([['url' => 'ftp://page.example/article']])]
    #[TestWith([['url' => 'https://page.example:8443/article']])]
    #[TestWith([['url' => 'https://name@page.example/article']])]
    public function test_rejects_invalid_json_url(array $payload): void
    {
        $this->authenticateAccount();

        $this->postJson('/api/open-graph-image', $payload)->assertUnprocessable()->assertJsonValidationErrors('url');
    }

    public function test_query_string_does_not_supply_the_url(): void
    {
        $this->authenticateAccount();

        $this->postJson('/api/open-graph-image?url=https%3A%2F%2Fpage.example')->assertUnprocessable();
    }

    public function test_requires_the_existing_csrf_token(): void
    {
        $this->app->bind(PreventRequestForgery::class, static fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->authenticateAccount();

        $this->postJson('/api/open-graph-image', [])->assertStatus(419);
        $token = $this->getJson('/api/csrf-token')->assertOk()->json('csrf_token');
        $this->postJson('/api/open-graph-image', [], ['X-CSRF-TOKEN' => $token])->assertUnprocessable();
    }

    public function test_limits_requests_per_account_regardless_of_url(): void
    {
        $this->authenticateAccount();
        foreach (range(1, 10) as $attempt) {
            $this->postJson('/api/open-graph-image', ['url' => "/invalid/$attempt"])->assertUnprocessable();
        }

        $this->postJson('/api/open-graph-image', ['url' => '/invalid/11'])->assertTooManyRequests();
    }

    #[TestWith(['https://images.example/cover.jpg'])]
    #[TestWith([null])]
    public function test_returns_the_service_result(?string $imageUrl): void
    {
        $this->authenticateAccount();
        $url = 'HTTPS://PAGE.EXAMPLE.:443/article';
        $this->mock(OpenGraphImageServiceInterface::class)
            ->shouldReceive('findImageUrl')
            ->with($url)
            ->once()->andReturn($imageUrl);

        $this->postJson('/api/open-graph-image', ['url' => $url])
            ->assertOk()->assertExactJson(['image_url' => $imageUrl]);
    }

    public function test_converts_the_service_invalid_url_exception_to_a_validation_error(): void
    {
        $this->authenticateAccount();
        $this->mock(OpenGraphImageServiceInterface::class)
            ->shouldReceive('findImageUrl')->with('/article')->once()
            ->andThrow(new InvalidArgumentException('Invalid HTTP URL.'));

        $this->postJson('/api/open-graph-image', ['url' => '/article'])
            ->assertUnprocessable()->assertJsonValidationErrors('url');
    }

    public function test_the_real_service_returns_null_for_a_non_public_address(): void
    {
        $this->authenticateAccount();

        $this->postJson('/api/open-graph-image', ['url' => 'https://127.0.0.1/article'])
            ->assertOk()->assertExactJson(['image_url' => null]);
    }

    private function authenticateAccount(): void
    {
        DB::table('accounts')->insert([
            'account_identifier' => self::ACCOUNT,
            'account_name' => 'Reader',
            'email_address' => 'reader@example.com',
        ]);
        $this->withSession(['account_identifier' => self::ACCOUNT]);
    }
}
