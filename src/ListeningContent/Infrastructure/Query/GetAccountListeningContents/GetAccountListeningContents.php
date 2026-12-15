<?php

declare(strict_types=1);

namespace Src\ListeningContent\Infrastructure\Query\GetAccountListeningContents;

use Illuminate\Support\Facades\DB;
use Src\ListeningContent\Application\UseCase\Query\GetAccountListeningContents\GetAccountListeningContentsInputPort;
use Src\ListeningContent\Application\UseCase\Query\GetAccountListeningContents\GetAccountListeningContentsInterface;
use Src\ListeningContent\Application\UseCase\Query\GetAccountListeningContents\GetAccountListeningContentsOutput;
use Src\ListeningContent\Application\UseCase\Query\GetAccountListeningContents\GetAccountListeningContentsOutputPort;

final class GetAccountListeningContents implements GetAccountListeningContentsInterface
{
    public function execute(GetAccountListeningContentsInputPort $input): ?GetAccountListeningContentsOutputPort
    {
        $accountIdentifier = $input->accountIdentifier();

        $account = DB::table('accounts')->where('account_identifier', $accountIdentifier)
            ->where('available', true)->where('status', 'active');
        if (! $account->exists()) {
            return null;
        }

        $items = DB::table('listening_contents')
            ->join('accounts', 'accounts.account_identifier', '=', 'listening_contents.account_identifier')
            ->where('accounts.account_identifier', $accountIdentifier)
            ->where('accounts.available', true)
            ->where('accounts.status', 'active')
            ->orderBy('listening_contents.created_at')
            ->orderBy('listening_contents.listening_content_identifier')
            ->get(['listening_contents.listening_content_identifier', 'listening_contents.url', 'listening_contents.title'])
            ->map(static fn (object $content): array => [
                'listening_content_identifier' => $content->listening_content_identifier,
                'url' => $content->url,
                'title' => $content->title,
            ])->all();

        return new GetAccountListeningContentsOutput($items);
    }
}
