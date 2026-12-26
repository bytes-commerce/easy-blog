<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\EventListener;

use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\EventListener\PostImageCleanupListener;
use BytesCommerce\EasyBlog\Service\PostImageStorage;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\Persistence\ObjectManager;
use PHPUnit\Framework\TestCase;

final class PostImageCleanupListenerTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/easy-blog-listener-' . bin2hex(random_bytes(6));
        mkdir($this->projectDir . '/public/uploads', 0777, true);
    }

    protected function tearDown(): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->projectDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item instanceof \SplFileInfo;
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($this->projectDir);
    }

    public function testDeletesImageOnPostRemove(): void
    {
        $file = $this->projectDir . '/public/uploads/post.jpg';
        file_put_contents($file, 'image');

        $post = new Post();
        $post->setImage('post.jpg');

        $listener = new PostImageCleanupListener(new PostImageStorage($this->projectDir, 'public/uploads/'));
        $listener->postRemove(new LifecycleEventArgs($post, $this->createStub(ObjectManager::class)));

        self::assertFileDoesNotExist($file);
    }
}
