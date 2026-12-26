<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Event;

use BytesCommerce\EasyBlog\Entity\Post;

final readonly class PostEvent
{
    public function __construct(
        public Post $post,
    ) {
    }
}
