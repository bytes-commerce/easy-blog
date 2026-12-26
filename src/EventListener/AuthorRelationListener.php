<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\EventListener;

use BytesCommerce\EasyBlog\Entity\Post;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;

final readonly class AuthorRelationListener
{
    public function __construct(
        private bool $enabled,
    ) {
    }

    public function loadClassMetadata(LoadClassMetadataEventArgs $args): void
    {
        $metadata = $args->getClassMetadata();

        if ($metadata->getName() !== Post::class || ! isset($metadata->associationMappings['users'])) {
            return;
        }

        if (! $this->enabled) {
            unset($metadata->associationMappings['users']);
        }
    }
}
