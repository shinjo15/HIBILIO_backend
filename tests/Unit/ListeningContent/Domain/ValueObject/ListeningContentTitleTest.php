<?php

declare(strict_types=1);

namespace Tests\Unit\ListeningContent\Domain\ValueObject;

use PHPUnit\Framework\TestCase;
use Src\ListeningContent\Domain\Exception\ListeningContentTitleTooLongException;
use Src\ListeningContent\Domain\ValueObject\ListeningContentTitle;

final class ListeningContentTitleTest extends TestCase
{
    public function test_accepts_50_characters(): void
    {
        $title = str_repeat('音', 50);

        self::assertSame($title, (new ListeningContentTitle($title))->value());
    }

    public function test_rejects_more_than_50_characters(): void
    {
        $this->expectException(ListeningContentTitleTooLongException::class);
        $this->expectExceptionMessage('コンテンツのタイトルは50文字以内で入力してください。');

        new ListeningContentTitle(str_repeat('音', 51));
    }
}
