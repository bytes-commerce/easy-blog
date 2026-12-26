<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Service;

use Webmozart\Assert\Assert;

final readonly class PostImageStorage
{
    private string $uploadDir;

    public function __construct(string $projectDir, string $uploadDir)
    {
        Assert::stringNotEmpty($projectDir, 'Project directory must not be empty.');
        Assert::stringNotEmpty($uploadDir, 'Upload directory must not be empty.');
        $normalizedUploadDir = str_replace('\\', '/', $uploadDir);
        $this->uploadDir = str_starts_with($normalizedUploadDir, '/')
            ? rtrim($normalizedUploadDir, '/')
            : rtrim(str_replace('\\', '/', $projectDir), '/').'/'.trim($normalizedUploadDir, '/');
    }

    public function delete(?string $image): void
    {
        if ($image === null || trim($image) === '') {
            return;
        }

        $realBase = realpath($this->uploadDir);
        if ($realBase === false) {
            return;
        }

        $path = $this->uploadDir.'/'.ltrim(str_replace('\\', '/', $image), '/');
        $realPath = realpath($path);
        if ($realPath === false || ! is_file($realPath)) {
            return;
        }

        if (! str_starts_with($realPath, $realBase.\DIRECTORY_SEPARATOR)) {
            return;
        }

        unlink($realPath);
    }
}
