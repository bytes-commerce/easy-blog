<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Event;

use BytesCommerce\EasyBlog\Entity\Faq;

final readonly class FaqEvent
{
    public function __construct(
        public Faq $faq,
    ) {
    }
}
