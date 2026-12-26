<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Twig;

use BytesCommerce\EasyBlog\Service\ContentSanitizer;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class EasyBlogHtmlExtension extends AbstractExtension
{
    public function __construct(
        private readonly ContentSanitizer $sanitizer,
    ) {
    }

    /**
     * @return list<TwigFilter>
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('easy_blog_html', $this->sanitize(...), [
                'is_safe' => ['html'],
            ]),
        ];
    }

    public function sanitize(?string $html): string
    {
        return $this->sanitizer->sanitize($html ?? '');
    }
}
