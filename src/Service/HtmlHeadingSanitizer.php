<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Service;

final class HtmlHeadingSanitizer
{




    public static function downgradeH1ToH2(string $html): string
    {
        return preg_replace('/<(\/?)h1(\b[^>]*)>/i', '<$1h2$2>', $html) ?? $html;
    }
}
