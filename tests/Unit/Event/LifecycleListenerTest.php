<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Event;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Faq;
use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Event\CategoryEvent;
use BytesCommerce\EasyBlog\Event\EasyBlogEvents;
use BytesCommerce\EasyBlog\Event\FaqEvent;
use BytesCommerce\EasyBlog\Event\PostEvent;
use BytesCommerce\EasyBlog\EventListener\LifecycleListener;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class LifecycleListenerTest extends TestCase
{
    public function testDispatchesAllPostEvents(): void
    {
        $dispatcher = new EventDispatcher();
        $listener = new LifecycleListener($dispatcher);
        $events = [];
        $record = static function (string $eventName) use (&$events): callable {
            return static function (PostEvent $event) use (&$events, $eventName): void {
                $events[] = [$eventName, $event->post];
            };
        };

        foreach ([
            EasyBlogEvents::POST_SAVING,
            EasyBlogEvents::POST_SAVED,
            EasyBlogEvents::POST_DELETING,
            EasyBlogEvents::POST_DELETED,
        ] as $eventName) {
            $dispatcher->addListener($eventName, $record($eventName));
        }

        $post = new Post();
        $args = new LifecycleEventArgs($post, $this->createStub(ObjectManager::class));

        $listener->prePersist($args);
        $listener->preUpdate($args);
        $listener->postPersist($args);
        $listener->postUpdate($args);
        $listener->preRemove($args);
        $listener->postRemove($args);

        self::assertSame([
            [EasyBlogEvents::POST_SAVING, $post],
            [EasyBlogEvents::POST_SAVING, $post],
            [EasyBlogEvents::POST_SAVED, $post],
            [EasyBlogEvents::POST_SAVED, $post],
            [EasyBlogEvents::POST_DELETING, $post],
            [EasyBlogEvents::POST_DELETED, $post],
        ], $events);
    }

    public function testDispatchesCategoryEvents(): void
    {
        $dispatcher = new EventDispatcher();
        $listener = new LifecycleListener($dispatcher);
        $received = null;
        $dispatcher->addListener(EasyBlogEvents::CATEGORY_SAVED, static function (CategoryEvent $event) use (&$received): void {
            $received = $event->category;
        });

        $category = new Category();
        $listener->postPersist(new LifecycleEventArgs($category, $this->createStub(ObjectManager::class)));

        self::assertSame($category, $received);
    }

    public function testDispatchesFaqEvents(): void
    {
        $dispatcher = new EventDispatcher();
        $listener = new LifecycleListener($dispatcher);
        $received = null;
        $dispatcher->addListener(EasyBlogEvents::FAQ_DELETED, static function (FaqEvent $event) use (&$received): void {
            $received = $event->faq;
        });

        $faq = new Faq();
        $listener->postRemove(new LifecycleEventArgs($faq, $this->createStub(ObjectManager::class)));

        self::assertSame($faq, $received);
    }

    public function testIgnoresUnrelatedEntities(): void
    {
        $dispatcher = new EventDispatcher();
        $listener = new LifecycleListener($dispatcher);
        $called = false;
        $dispatcher->addListener(EasyBlogEvents::POST_SAVING, static function () use (&$called): void {
            $called = true;
        });

        $listener->prePersist(new LifecycleEventArgs(new stdClass(), $this->createStub(ObjectManager::class)));

        self::assertFalse($called);
    }
}
