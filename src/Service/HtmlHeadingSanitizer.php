<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Service;

final class HtmlHeadingSanitizer
{
    /**
     * Replaces all HTML <h1> / </h1> tags (including those with attributes) with <h2> / </h2>
     * so rich-text content never introduces a second top-level heading alongside the page title.
     */
    public static function downgradeH1ToH2(string $html): string
    {
        return preg_replace('/<(\/?)h1(\b[^>]*)>/i', '<$1h2$2>', $html) ?? $html;
    }
}
