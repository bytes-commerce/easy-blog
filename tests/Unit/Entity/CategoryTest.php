<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Entity;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Post;
use PHPUnit\Framework\TestCase;
use Webmozart\Assert\InvalidArgumentException;

final class CategoryTest extends TestCase
{
    public function testCategoryCreation(): void
    {
        $category = new Category();
        $category->setName('Technology');
        $category->setSlug('technology');

        self::assertSame('Technology', $category->getName());
        self::assertSame('technology', $category->getSlug());
    }

    public function testCategoryToString(): void
    {
        $category = new Category();
        $category->setName('Tech');

        self::assertSame('Tech', (string) $category);
    }

    public function testCategoryDescription(): void
    {
        $category = new Category();
        $category->setDescription('<p>This is a tech category</p>');
        $category->setBottomDescription('<p>More info at the bottom</p>');

        self::assertSame('<p>This is a tech category</p>', $category->getDescription());
        self::assertSame('<p>More info at the bottom</p>', $category->getBottomDescription());
    }

    public function testCategorySortOrder(): void
    {
        $category = new Category();
        $category->setSortOrder(5);

        self::assertSame(5, $category->getSortOrder());
    }

    public function testCategoryAccessCounter(): void
    {
        $category = new Category();
        $category->setAccessCounter(250);

        self::assertSame(250, $category->getAccessCounter());
    }

    public function testCategorySeoData(): void
    {
        $category = new Category();
        $category->setSeoTitle('Tech SEO Title');
        $category->setSeoDescription('Tech SEO Description');
        $category->setSeoKeywords('tech, technology, gadgets');

        self::assertSame('Tech SEO Title', $category->getSeoTitle());
        self::assertSame('Tech SEO Description', $category->getSeoDescription());
        self::assertSame('tech, technology, gadgets', $category->getSeoKeywords());
    }

    public function testRejectsInvalidValues(): void
    {
        $category = new Category();
        try {
            $category->setName('');
            self::fail('empty name must fail');
        } catch (InvalidArgumentException) {
        }
        try {
            $category->setSlug('/leading');
            self::fail('leading slash must fail');
        } catch (InvalidArgumentException) {
        }
        try {
            $category->setAccessCounter(-1);
            self::fail('negative counter must fail');
        } catch (InvalidArgumentException) {
        }
        try {
            $category->addChild($category);
            self::fail('self child must fail');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        $category->setParent($category);
    }

    public function testCategoryParentChildRelation(): void
    {
        $parent = new Category();
        $parent->setName('Parent Category');
        $parent->setSlug('parent-category');

        $child = new Category();
        $child->setName('Child Category');
        $child->setSlug('child-category');

        $parent->addChild($child);

        self::assertSame($parent, $child->getParent());
        self::assertCount(1, $parent->getChildren());
        self::assertTrue($parent->getChildren()->contains($child));
    }

    public function testRemoveChild(): void
    {
        $parent = new Category();
        $parent->setName('Parent Category');
        $parent->setSlug('parent-category');

        $child = new Category();
        $child->setName('Child Category');
        $child->setSlug('child-category');

        $parent->addChild($child);
        self::assertCount(1, $parent->getChildren());

        $parent->removeChild($child);
        self::assertCount(0, $parent->getChildren());
        self::assertNull($child->getParent());
    }

    public function testCategoryPostRelation(): void
    {
        $category = new Category();
        $category->setName('Tech');
        $category->setSlug('tech');

        $post = new Post();
        $post->setName('Test Post');
        $post->setSlug('test-post');
        $post->setContent('Content');

        $category->addPost($post);

        self::assertCount(1, $category->getPosts());
        self::assertTrue($category->getPosts()->contains($post));
    }

    public function testRemovePost(): void
    {
        $category = new Category();
        $category->setName('Tech');
        $category->setSlug('tech');

        $post = new Post();
        $post->setName('Test Post');
        $post->setSlug('test-post');
        $post->setContent('Content');

        $category->addPost($post);
        self::assertCount(1, $category->getPosts());

        $category->removePost($post);
        self::assertCount(0, $category->getPosts());
    }
}
