<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Service;

use BytesCommerce\EasyBlog\Service\ContentSanitizer;
use PHPUnit\Framework\TestCase;

final class ContentSanitizerTest extends TestCase
{
    public function testRemovesActiveContentAndKeepsSafeMarkup(): void
    {
        $sanitizer = new ContentSanitizer();

        $result = $sanitizer->sanitize(
            '<h2>Title</h2><p onclick="alert(1)">Text <a href="javascript:alert(1)">bad</a> '
            . '<a href="https://example.com" target="_blank">good</a></p><script>alert(1)</script>'
            . '<img src="https://example.com/x.png" alt="x" onerror="alert(1)">',
        );

        self::assertStringNotContainsString('<script', $result);
        self::assertStringNotContainsString('javascript:', $result);
        self::assertStringNotContainsString('onclick', $result);
        self::assertStringNotContainsString('onerror', $result);
        self::assertStringContainsString('<h2>Title</h2>', $result);
        self::assertStringContainsString('https://example.com/x.png', $result);
        self::assertStringContainsString('rel="noopener noreferrer"', $result);
    }

    public function testSanitizeNullableKeepsNull(): void
    {
        $sanitizer = new ContentSanitizer();

        self::assertNull($sanitizer->sanitizeNullable(null));
        self::assertSame('', $sanitizer->sanitizeNullable(''));
    }
}
