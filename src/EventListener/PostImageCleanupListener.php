<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\EventListener;

use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Service\PostImageStorage;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\Persistence\ObjectManager;

final readonly class PostImageCleanupListener
{
    public function __construct(
        private PostImageStorage $imageStorage,
    ) {
    }

    /**
     * @param LifecycleEventArgs<ObjectManager> $args
     */
    public function postRemove(LifecycleEventArgs $args): void
    {
        $object = $args->getObject();

        if (! $object instanceof Post) {
            return;
        }

        $this->imageStorage->delete($object->getImage());
    }
}
