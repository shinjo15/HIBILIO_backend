<?php

declare(strict_types=1);

namespace Tests\Unit\OpenGraphImage\Infrastructure;

use PHPUnit\Framework\TestCase;
use Src\OpenGraphImage\Infrastructure\Service\PageResponseBuffer;

final class PageResponseBufferTest extends TestCase
{
    public function test_aborts_at_the_cumulative_header_byte_limit(): void
    {
        $buffer = new PageResponseBuffer;
        $line = 'X-Fixture: '.str_repeat('a', 1000)."\r\n";
        for ($i = 0; $i < 32; $i++) {
            self::assertSame(strlen($line), $buffer->appendHeader($line));
        }

        self::assertSame(0, $buffer->appendHeader($line));
    }

    public function test_aborts_at_the_cumulative_body_byte_limit(): void
    {
        $buffer = new PageResponseBuffer;
        $chunk = str_repeat('a', 256 * 1024);
        self::assertSame(strlen($chunk), $buffer->appendBody($chunk));
        self::assertSame(strlen($chunk), $buffer->appendBody($chunk));
        self::assertSame(0, $buffer->appendBody('a'));
    }

    public function test_uses_only_final_response_headers_and_rejects_ambiguous_location(): void
    {
        $buffer = new PageResponseBuffer;
        foreach (["HTTP/1.1 103 Early Hints\r\n", "Location: /unrelated\r\n", "\r\n", "HTTP/1.1 302 Found\r\n", "Location: /next\r\n"] as $line) {
            self::assertSame(strlen($line), $buffer->appendHeader($line));
        }

        self::assertSame(0, $buffer->appendHeader("LOCATION: /another\r\n"));
    }
}
