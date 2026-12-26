<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Service;

use BytesCommerce\EasyBlog\Service\PostImageStorage;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class PostImageStorageTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/easy-blog-storage-'.bin2hex(random_bytes(6));
        mkdir($this->projectDir.'/public/uploads', 0777, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->projectDir);
    }

    public function testDeletesImageInsideUploadDir(): void
    {
        $file = $this->projectDir.'/public/uploads/image.jpg';
        file_put_contents($file, 'image');

        $storage = new PostImageStorage($this->projectDir, 'public/uploads/');
        $storage->delete('image.jpg');

        self::assertFileDoesNotExist($file);
    }

    public function testDoesNotDeleteOutsideUploadDir(): void
    {
        $outside = $this->projectDir.'/outside.jpg';
        file_put_contents($outside, 'outside');

        $storage = new PostImageStorage($this->projectDir, 'public/uploads/');
        $storage->delete('../outside.jpg');

        self::assertFileExists($outside);
    }

    public function testIgnoresEmptyAndMissingImage(): void
    {
        $storage = new PostImageStorage($this->projectDir, 'public/uploads/');
        $storage->delete(null);
        $storage->delete('');
        $storage->delete('missing.jpg');

        self::assertDirectoryExists($this->projectDir.'/public/uploads');
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            if (! $item instanceof SplFileInfo) {
                continue;
            }
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($directory);
    }
}
