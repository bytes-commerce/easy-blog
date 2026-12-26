<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Integration\Repository;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\EventListener\AuthorRelationListener;
use BytesCommerce\EasyBlog\Repository\CategoryRepository;
use BytesCommerce\EasyBlog\Tests\Support\TestManagerRegistry;
use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

final class CategoryRepositoryTest extends TestCase
{
    private EntityManager $entityManager;

    private CategoryRepository $repository;

    protected function setUp(): void
    {
        $config = ORMSetup::createAttributeMetadataConfig(
            paths: [dirname(__DIR__, 3).'/src/Entity'],
            isDevMode: true,
        );
        $config->enableNativeLazyObjects(true);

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

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->close();
    }

    public function testAddCategory(): void
    {
        $category = new Category();
        $category->setName('Technology');
        $category->setSlug('technology');

        $this->repository->add($category);

        self::assertNotNull($category->getId());
        self::assertInstanceOf(DateTimeImmutable::class, $category->getCreatedAt());
    }

    public function testFindCategoryBySlug(): void
    {
        $category = new Category();
        $category->setName('Technology');
        $category->setSlug('technology');

        $this->repository->add($category);

        $found = $this->repository->findOneBy([
            'slug' => 'technology',
        ]);
        self::assertInstanceOf(Category::class, $found);

        self::assertSame($category->getId(), $found->getId());
        self::assertSame('Technology', $found->getName());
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

        self::assertCount(2, $categories);
    }

    public function testDeleteCategory(): void
    {
        $category = new Category();
        $category->setName('To Delete');
        $category->setSlug('to-delete');

        $this->repository->add($category);
        $id = $category->getId();
        self::assertInstanceOf(Category::class, $this->repository->find($id));

        $this->repository->delete($category);

        self::assertNull($this->repository->find($id));
    }
}
