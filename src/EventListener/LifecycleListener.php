<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\EventListener;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Faq;
use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Event\CategoryEvent;
use BytesCommerce\EasyBlog\Event\EasyBlogEvents;
use BytesCommerce\EasyBlog\Event\FaqEvent;
use BytesCommerce\EasyBlog\Event\PostEvent;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\Persistence\ObjectManager;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final readonly class LifecycleListener
{
    public function __construct(
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * @param LifecycleEventArgs<ObjectManager> $args
     */
    public function prePersist(LifecycleEventArgs $args): void
    {
        $this->dispatchSaving($args->getObject());
    }

    /**
     * @param LifecycleEventArgs<ObjectManager> $args
     */
    public function preUpdate(LifecycleEventArgs $args): void
    {
        $this->dispatchSaving($args->getObject());
    }

    /**
     * @param LifecycleEventArgs<ObjectManager> $args
     */
    public function postPersist(LifecycleEventArgs $args): void
    {
        $this->dispatchSaved($args->getObject());
    }

    /**
     * @param LifecycleEventArgs<ObjectManager> $args
     */
    public function postUpdate(LifecycleEventArgs $args): void
    {
        $this->dispatchSaved($args->getObject());
    }

    /**
     * @param LifecycleEventArgs<ObjectManager> $args
     */
    public function preRemove(LifecycleEventArgs $args): void
    {
        $this->dispatchDeleting($args->getObject());
    }

    /**
     * @param LifecycleEventArgs<ObjectManager> $args
     */
    public function postRemove(LifecycleEventArgs $args): void
    {
        $this->dispatchDeleted($args->getObject());
    }

    private function dispatchSaving(object $entity): void
    {
        if ($entity instanceof Post) {
            $this->eventDispatcher->dispatch(new PostEvent($entity), EasyBlogEvents::POST_SAVING);
        } elseif ($entity instanceof Category) {
            $this->eventDispatcher->dispatch(new CategoryEvent($entity), EasyBlogEvents::CATEGORY_SAVING);
        } elseif ($entity instanceof Faq) {
            $this->eventDispatcher->dispatch(new FaqEvent($entity), EasyBlogEvents::FAQ_SAVING);
        }
    }

    private function dispatchSaved(object $entity): void
    {
        if ($entity instanceof Post) {
            $this->eventDispatcher->dispatch(new PostEvent($entity), EasyBlogEvents::POST_SAVED);
        } elseif ($entity instanceof Category) {
            $this->eventDispatcher->dispatch(new CategoryEvent($entity), EasyBlogEvents::CATEGORY_SAVED);
        } elseif ($entity instanceof Faq) {
            $this->eventDispatcher->dispatch(new FaqEvent($entity), EasyBlogEvents::FAQ_SAVED);
        }
    }

    private function dispatchDeleting(object $entity): void
    {
        if ($entity instanceof Post) {
            $this->eventDispatcher->dispatch(new PostEvent($entity), EasyBlogEvents::POST_DELETING);
        } elseif ($entity instanceof Category) {
            $this->eventDispatcher->dispatch(new CategoryEvent($entity), EasyBlogEvents::CATEGORY_DELETING);
        } elseif ($entity instanceof Faq) {
            $this->eventDispatcher->dispatch(new FaqEvent($entity), EasyBlogEvents::FAQ_DELETING);
        }
    }

    private function dispatchDeleted(object $entity): void
    {
        if ($entity instanceof Post) {
            $this->eventDispatcher->dispatch(new PostEvent($entity), EasyBlogEvents::POST_DELETED);
        } elseif ($entity instanceof Category) {
            $this->eventDispatcher->dispatch(new CategoryEvent($entity), EasyBlogEvents::CATEGORY_DELETED);
        } elseif ($entity instanceof Faq) {
            $this->eventDispatcher->dispatch(new FaqEvent($entity), EasyBlogEvents::FAQ_DELETED);
        }
    }
}
