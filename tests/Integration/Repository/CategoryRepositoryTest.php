<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Integration\Repository;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Repository\CategoryRepository;
use BytesCommerce\EasyBlog\Tests\Support\TestManagerRegistry;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use BytesCommerce\EasyBlog\EventListener\AuthorRelationListener;
use Doctrine\ORM\Events;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

final class CategoryRepositoryTest extends TestCase
{
    private EntityManager $entityManager;
    private CategoryRepository $repository;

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
        $this->repository = new CategoryRepository(new TestManagerRegistry($this->entityManager));

        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testAddCategory(): void
    {
        $category = new Category();
        $category->setName('Technology');
        $category->setSlug('technology');

        $this->repository->add($category);

        $this->assertNotNull($category->getId());
        $this->assertNotNull($category->getCreatedAt());
    }

    public function testFindCategoryBySlug(): void
    {
        $category = new Category();
        $category->setName('Technology');
        $category->setSlug('technology');

        $this->repository->add($category);

        $found = $this->repository->findOneBy(['slug' => 'technology']);

        $this->assertSame($category->getId(), $found->getId());
        $this->assertEquals('Technology', $found->getName());
    }

    public function testFindAllCategories(): void
    {
        $cat1 = new Category();
        $cat1->setName('Tech');
        $cat1->setSlug('tech');

        $cat2 = new Category();
        $cat2->setName('Science');
        $cat2->setSlug('science');

        $this->repository->add($cat1);
        $this->repository->add($cat2);

        $categories = $this->repository->findAll();

        $this->assertCount(2, $categories);
    }

    public function testDeleteCategory(): void
    {
        $category = new Category();
        $category->setName('To Delete');
        $category->setSlug('to-delete');

        $this->repository->add($category);
        $id = $category->getId();
        $this->assertNotNull($this->repository->find($id));

        $this->repository->delete($category);

        $this->assertNull($this->repository->find($id));
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->close();
    }
}
