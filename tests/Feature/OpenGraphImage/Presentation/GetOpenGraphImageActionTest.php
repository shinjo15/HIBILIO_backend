<?php

declare(strict_types=1);

namespace Tests\Feature\OpenGraphImage\Presentation;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Src\OpenGraphImage\Application\HttpUrl;
use Src\OpenGraphImage\Application\Service\OpenGraphImageServiceInterface;
use Src\OpenGraphImage\Infrastructure\Http\PageNetwork;
use Src\OpenGraphImage\Infrastructure\Http\PageResponse;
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
        $this->mock(OpenGraphImageServiceInterface::class)
            ->shouldReceive('findImageUrl')
            ->withArgs(fn (HttpUrl $url) => $url->value === 'https://page.example/article')
            ->once()->andReturn($imageUrl);

        $this->postJson('/api/open-graph-image', ['url' => 'https://page.example/article'])
            ->assertOk()->assertExactJson(['image_url' => $imageUrl]);
    }

    public function test_returns_the_image_resolved_against_the_final_page_without_fetching_it(): void
    {
        $this->authenticateAccount();
        $network = $this->mock(PageNetwork::class);
        $network->shouldReceive('resolve')->with('page.example', \Mockery::type('int'))->once()->andReturn(['93.184.216.34']);
        $network->shouldReceive('resolve')->with('another.example', \Mockery::type('int'))->twice()->andReturn(['1.1.1.1', '2606:4700::1111']);
        $network->shouldReceive('get')->withArgs(fn (HttpUrl $url, string $ip) => $url->value === 'https://page.example/article' && $ip === '93.184.216.34')
            ->once()->andReturn(new PageResponse(302, ['location' => 'https://another.example/articles/new'], ''));
        $network->shouldReceive('get')->withArgs(fn (HttpUrl $url, string $ip) => $url->value === 'https://another.example/articles/new' && $ip === '1.1.1.1')
            ->once()->andReturn(new PageResponse(200, ['content-type' => 'text/html; charset=UTF-8'], '<html><head><meta property="og:image" content="../cover.jpg?x=1&amp;y=2"></head></html>'));

        $this->postJson('/api/open-graph-image', ['url' => 'https://page.example/article'])
            ->assertOk()->assertExactJson(['image_url' => 'https://another.example/cover.jpg?x=1&y=2']);
    }

    #[TestWith([null])]
    #[TestWith([403])]
    #[TestWith([200])]
    public function test_returns_null_when_the_page_does_not_supply_an_image(?int $status): void
    {
        $this->authenticateAccount();
        $network = $this->mock(PageNetwork::class);
        $network->shouldReceive('resolve')->once()->andReturn(['93.184.216.34']);
        $network->shouldReceive('get')->once()->andReturn($status === null ? null : new PageResponse($status, ['content-type' => 'text/html'], '<title>No image</title>'));

        $this->postJson('/api/open-graph-image', ['url' => 'https://page.example/article'])
            ->assertOk()->assertExactJson(['image_url' => null]);
    }

    #[TestWith(['127.0.0.1'])]
    #[TestWith(['10.0.0.1'])]
    #[TestWith(['169.254.1.1'])]
    #[TestWith(['224.0.0.1'])]
    #[TestWith(['ff02::1'])]
    #[TestWith(['64:ff9b::1'])]
    #[TestWith(['::ffff:8.8.8.8'])]
    #[TestWith(['2002::1'])]
    public function test_rejects_the_entire_dns_result_when_one_address_is_not_public(string $address): void
    {
        $this->authenticateAccount();
        $network = $this->mock(PageNetwork::class);
        $network->shouldReceive('resolve')->once()->andReturn(['93.184.216.34', $address]);
        $network->shouldNotReceive('get');

        $this->postJson('/api/open-graph-image', ['url' => 'https://page.example/article'])
            ->assertOk()->assertExactJson(['image_url' => null]);
    }

    #[TestWith([302, ['location' => 'https://restricted.example/article'], ''])]
    #[TestWith([200, ['content-type' => 'text/html'], '<meta property="og:image" content="//restricted.example/cover.jpg">'])]
    public function test_validates_the_dns_of_redirects_and_images(int $status, array $headers, string $html): void
    {
        $this->authenticateAccount();
        $network = $this->mock(PageNetwork::class);
        $network->shouldReceive('resolve')->with('page.example', \Mockery::type('int'))->once()->andReturn(['93.184.216.34']);
        $network->shouldReceive('resolve')->with('restricted.example', \Mockery::type('int'))->once()->andReturn(['10.0.0.1']);
        $network->shouldReceive('get')->once()->andReturn(new PageResponse($status, $headers, $html));

        $this->postJson('/api/open-graph-image', ['url' => 'https://page.example/article'])
            ->assertOk()->assertExactJson(['image_url' => null]);
    }

    public function test_stops_after_three_redirects(): void
    {
        $this->authenticateAccount();
        $network = $this->mock(PageNetwork::class);
        $network->shouldReceive('resolve')->times(4)->andReturn(['93.184.216.34']);
        $network->shouldReceive('get')->times(4)->andReturn(new PageResponse(302, ['location' => '/next'], ''));

        $this->postJson('/api/open-graph-image', ['url' => 'https://page.example/article'])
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
