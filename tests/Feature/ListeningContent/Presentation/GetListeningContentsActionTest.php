<?php

declare(strict_types=1);

namespace Tests\Feature\ListeningContent\Presentation;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GetListeningContentsActionTest extends TestCase
{
    use RefreshDatabase;

    private const USER = '11111111-1111-4111-8111-111111111111';

    private const OTHER = '22222222-2222-4222-8222-222222222222';

    private const MISSING = '33333333-3333-4333-8333-333333333333';

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        if ($app['config']->get('database.default') !== 'sqlite' || $app['config']->get('database.connections.sqlite.database') !== ':memory:' || $app['config']->get('database.connections.sqlite.url')) {
            throw new \RuntimeException('Tests require an isolated in-memory SQLite database.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('accounts')->insert([
            ['account_identifier' => self::USER, 'account_name' => 'User', 'email_address' => 'user@example.com'],
            ['account_identifier' => self::OTHER, 'account_name' => 'Other', 'email_address' => 'other@example.com'],
        ]);
    }

    public function test_my_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/my/listening-contents')->assertUnauthorized();
    }

    public function test_invalid_or_missing_account_session_is_unauthenticated(): void
    {
        foreach ([[], '', self::MISSING] as $identifier) {
            $this->withSession(['account_identifier' => $identifier])->getJson('/api/my/listening-contents')->assertUnauthorized();
        }
    }

    public function test_my_endpoint_returns_an_empty_list_when_nothing_is_registered(): void
    {
        $this->withSession(['account_identifier' => self::USER])->getJson('/api/my/listening-contents')->assertOk()->assertExactJson(['items' => []]);
    }

    public function test_my_endpoint_returns_only_the_session_accounts_registrations(): void
    {
        DB::table('accounts')->where('account_identifier', self::USER)->update(['visibility' => 'private']);
        DB::table('follows')->insert(['following_account_identifier' => self::OTHER, 'followed_account_identifier' => self::USER]);
        DB::table('listening_contents')->insert([
            ['listening_content_identifier' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', 'account_identifier' => self::USER, 'url' => 'https://example.com/same', 'title' => '朝の聞き流し'],
            ['listening_content_identifier' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb', 'account_identifier' => self::USER, 'url' => 'https://example.com/same', 'title' => null],
            ['listening_content_identifier' => 'cccccccc-cccc-4ccc-8ccc-cccccccccccc', 'account_identifier' => self::OTHER, 'url' => 'https://example.com/other', 'title' => '夜の聞き流し'],
        ]);

        $this->withSession(['account_identifier' => self::USER])
            ->getJson('/api/my/listening-contents')
            ->assertOk()
            ->assertExactJson(['items' => [
                ['listening_content_identifier' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', 'url' => 'https://example.com/same', 'title' => '朝の聞き流し'],
                ['listening_content_identifier' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb', 'url' => 'https://example.com/same', 'title' => null],
            ]]);
        $this->withSession(['account_identifier' => self::OTHER])
            ->getJson('/api/my/listening-contents?account_identifier='.self::USER)
            ->assertOk()
            ->assertExactJson(['items' => [
                ['listening_content_identifier' => 'cccccccc-cccc-4ccc-8ccc-cccccccccccc', 'url' => 'https://example.com/other', 'title' => '夜の聞き流し'],
            ]]);
    }

    #[DataProvider('formerEndpointAccessCases')]
    public function test_former_account_list_route_returns_not_found(string $visibility, ?string $viewer, bool $isFollower): void
    {
        DB::table('accounts')->where('account_identifier', self::OTHER)->update(['visibility' => $visibility]);
        DB::table('listening_contents')->insert([
            'listening_content_identifier' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'account_identifier' => self::OTHER,
            'url' => 'https://example.com/audio',
            'title' => '本人専用',
        ]);
        if ($isFollower) {
            DB::table('follows')->insert(['following_account_identifier' => self::USER, 'followed_account_identifier' => self::OTHER]);
        }
        if ($viewer !== null) {
            $this->withSession(['account_identifier' => $viewer]);
        }

        $this->getJson('/api/accounts/'.self::OTHER.'/listening-contents')->assertNotFound()->assertJsonMissingPath('items');
    }

    public static function formerEndpointAccessCases(): iterable
    {
        foreach (['public', 'private'] as $visibility) {
            yield "$visibility anonymous" => [$visibility, null, false];
            yield "$visibility non-follower" => [$visibility, self::USER, false];
            yield "$visibility follower" => [$visibility, self::USER, true];
            yield "$visibility owner" => [$visibility, self::OTHER, false];
        }
    }
}
