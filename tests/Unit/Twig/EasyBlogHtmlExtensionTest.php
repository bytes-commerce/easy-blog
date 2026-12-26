<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Twig;

use BytesCommerce\EasyBlog\Service\ContentSanitizer;
use BytesCommerce\EasyBlog\Twig\EasyBlogHtmlExtension;
use PHPUnit\Framework\TestCase;

final class EasyBlogHtmlExtensionTest extends TestCase
{
    public function testProvidesSanitizingFilter(): void
    {
        $extension = new EasyBlogHtmlExtension(new ContentSanitizer());
        $filters = $extension->getFilters();

        self::assertCount(1, $filters);
        self::assertSame('easy_blog_html', $filters[0]->getName());
        self::assertSame('', $extension->sanitize(null));
        self::assertSame('<p>ok</p>', $extension->sanitize('<p>ok</p><script>alert(1)</script>'));
    }
}
