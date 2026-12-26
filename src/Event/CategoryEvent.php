<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Event;

use BytesCommerce\EasyBlog\Entity\Category;

final readonly class CategoryEvent
{
    public function __construct(
        public Category $category,
    ) {
    }
}
