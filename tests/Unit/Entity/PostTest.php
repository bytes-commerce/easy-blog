<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Entity;

use BytesCommerce\EasyBlog\Entity\AuthorAwareInterface;
use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Faq;
use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Enum\BlogStateEnum;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Webmozart\Assert\InvalidArgumentException;

final class PostTest extends TestCase
{
    public function testPostCreation(): void
    {
        $post = new Post();
        $post->setName('Test Post');
        $post->setSlug('test-post');
        $post->setContent('<p>Test content</p>');

        self::assertSame('Test Post', $post->getName());
        self::assertSame('test-post', $post->getSlug());
        self::assertSame('<p>Test content</p>', $post->getContent());
        self::assertSame(BlogStateEnum::DRAFT, $post->getStatus());
    }

    public function testPostStatus(): void
    {
        $post = new Post();
        self::assertSame(BlogStateEnum::DRAFT, $post->getStatus());

        $post->setStatus(BlogStateEnum::PUBLISHED);
        self::assertSame(BlogStateEnum::PUBLISHED, $post->getStatus());
    }

    public function testUsersRelationWorksWhenUninitialized(): void
    {
        $reflection = new ReflectionClass(Post::class);
        $post = $reflection->newInstanceWithoutConstructor();
        $user = self::createStub(AuthorAwareInterface::class);

        self::assertCount(0, $post->getUsers());

        $post->addUser($user);
        self::assertCount(1, $post->getUsers());
        self::assertTrue($post->getUsers()->contains($user));

        $post->removeUser($user);
        self::assertCount(0, $post->getUsers());
    }

    public function testPostCategoryRelation(): void
    {
        $post = new Post();
        $category = new Category();
        $category->setName('Tech');
        $category->setSlug('tech');

        $post->addCategory($category);

        self::assertCount(1, $post->getCategories());
        self::assertTrue($post->getCategories()->contains($category));
    }

    public function testPostFaqRelation(): void
    {
        $post = new Post();
        $faq = new Faq();
        $faq->setQuestion('What is this?');
        $faq->setAnswer('This is a test FAQ.');

        $post->addFaq($faq);

        self::assertCount(1, $post->getFaqs());
        self::assertTrue($post->getFaqs()->contains($faq));
        self::assertSame($post, $faq->getPost());
    }

    public function testPostSeoData(): void
    {
        $post = new Post();
        $post->setSeoTitle('SEO Title');
        $post->setSeoDescription('SEO Description');
        $post->setSeoKeywords('keyword1, keyword2');

        self::assertSame('SEO Title', $post->getSeoTitle());
        self::assertSame('SEO Description', $post->getSeoDescription());
        self::assertSame('keyword1, keyword2', $post->getSeoKeywords());
    }

    public function testPostImage(): void
    {
        $post = new Post();
        $post->setImage('blog/post-image.jpg');
        $post->setCredits('<a href="https://example.com">Image Source</a>');

        self::assertSame('blog/post-image.jpg', $post->getImage());
        self::assertSame('<a href="https://example.com">Image Source</a>', $post->getCredits());
    }

    public function testRejectsInvalidPostValues(): void
    {
        $post = new Post();
        try {
            $post->setName('');
            self::fail('empty name must fail');
        } catch (InvalidArgumentException) {
        }
        try {
            $post->setSlug('/leading');
            self::fail('leading slash must fail');
        } catch (InvalidArgumentException) {
        }
        try {
            $post->setAccessCounter(-1);
            self::fail('negative counter must fail');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        $post->setImage(str_repeat('a', 256));
    }

    public function testHideOnHomepage(): void
    {
        $post = new Post();
        self::assertFalse($post->isHideOnHomepage());
        $post->setHideOnHomepage(true);
        self::assertTrue($post->isHideOnHomepage());
    }

    public function testPostExcerpt(): void
    {
        $post = new Post();
        $post->setExcerpt('This is a short excerpt of the post.');

        self::assertSame('This is a short excerpt of the post.', $post->getExcerpt());
    }

    public function testPostAccessCounter(): void
    {
        $post = new Post();
        $post->setAccessCounter(100);

        self::assertSame(100, $post->getAccessCounter());
    }

    public function testRemoveCategory(): void
    {
        $post = new Post();
        $category = new Category();
        $category->setName('Tech');
        $category->setSlug('tech');

        $post->addCategory($category);
        self::assertCount(1, $post->getCategories());

        $post->removeCategory($category);
        self::assertCount(0, $post->getCategories());
    }

    public function testRemoveFaq(): void
    {
        $post = new Post();
        $faq = new Faq();
        $faq->setQuestion('What is this?');
        $faq->setAnswer('This is a test FAQ.');

        $post->addFaq($faq);
        self::assertCount(1, $post->getFaqs());
        self::assertSame($post, $faq->getPost());

        $post->removeFaq($faq);
        self::assertCount(0, $post->getFaqs());
        self::assertNull($faq->getPost());
    }
}
