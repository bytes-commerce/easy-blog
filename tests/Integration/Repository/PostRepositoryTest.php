<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Integration\Repository;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Enum\BlogStateEnum;
use BytesCommerce\EasyBlog\Repository\PostRepository;
use BytesCommerce\EasyBlog\Tests\Support\TestManagerRegistry;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use BytesCommerce\EasyBlog\EventListener\AuthorRelationListener;
use Doctrine\ORM\Events;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

final class PostRepositoryTest extends TestCase
{
    private EntityManager $entityManager;
    private PostRepository $repository;

    protected function setUp(): void
    {
        $config = ORMSetup::createAttributeMetadataConfig(
            paths: [dirname(__DIR__, 3) . '/src/Entity'],
            isDevMode: true,
        );
        if (PHP_VERSION_ID >= 80400) {
            $config->enableNativeLazyObjects(true);
        } else {
            $config->setProxyDir(sys_get_temp_dir() . '/easy-blog-proxies');
            $config->setProxyNamespace('EasyBlogProxies');
        }

        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $this->entityManager = new EntityManager($connection, $config);
        $this->entityManager->getEventManager()->addEventListener([Events::loadClassMetadata], new AuthorRelationListener(false));
        $this->repository = new PostRepository(new TestManagerRegistry($this->entityManager));

        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testAddPost(): void
    {
        $post = new Post();
        $post->setName('Test Post');
        $post->setSlug('test-post');
        $post->setContent('Test content');
        $post->setStatus(BlogStateEnum::PUBLISHED);

        $this->repository->add($post);

        $this->assertNotNull($post->getId());
        $this->assertNotNull($post->getCreatedAt());
        $this->assertNotNull($post->getUpdatedAt());
    }

    public function testFindPostById(): void
    {
        $post = new Post();
        $post->setName('Test Post');
        $post->setSlug('test-post');
        $post->setContent('Test content');
        $post->setStatus(BlogStateEnum::PUBLISHED);

        $this->repository->add($post);

        $found = $this->repository->find($post->getId());

        $this->assertSame($post->getId(), $found->getId());
        $this->assertEquals('Test Post', $found->getName());
    }

    public function testFindPublishedPosts(): void
    {
        $published = new Post();
        $published->setName('Published Post');
        $published->setSlug('published-post');
        $published->setContent('Published content');
        $published->setStatus(BlogStateEnum::PUBLISHED);

        $draft = new Post();
        $draft->setName('Draft Post');
        $draft->setSlug('draft-post');
        $draft->setContent('Draft content');
        $draft->setStatus(BlogStateEnum::DRAFT);

        $this->repository->add($published);
        $this->repository->add($draft);

        $publishedPosts = $this->repository->findBy(['status' => BlogStateEnum::PUBLISHED]);

        $this->assertCount(1, $publishedPosts);
        $this->assertEquals('Published Post', $publishedPosts[0]->getName());
    }

    public function testDeletePost(): void
    {
        $post = new Post();
        $post->setName('To Delete');
        $post->setSlug('to-delete');
        $post->setContent('Content');
        $post->setStatus(BlogStateEnum::DRAFT);

        $this->repository->add($post);
        $id = $post->getId();
        $this->assertNotNull($this->repository->find($id));

        $this->repository->delete($post);

        $this->assertNull($this->repository->find($id));
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->close();
    }
}
