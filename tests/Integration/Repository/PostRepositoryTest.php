<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Integration\Repository;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Faq;
use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Enum\BlogStateEnum;
use BytesCommerce\EasyBlog\EventListener\AuthorRelationListener;
use BytesCommerce\EasyBlog\Repository\CategoryRepository;
use BytesCommerce\EasyBlog\Repository\FaqRepository;
use BytesCommerce\EasyBlog\Repository\PostRepository;
use BytesCommerce\EasyBlog\Tests\Support\TestManagerRegistry;
use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use Webmozart\Assert\InvalidArgumentException;

final class PostRepositoryTest extends TestCase
{
    private EntityManager $entityManager;

    private PostRepository $repository;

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
        $this->repository = new PostRepository(new TestManagerRegistry($this->entityManager));

        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->close();
    }

    public function testFindPostsByCategoryChunksAndFiltersDrafts(): void
    {
        $category = $this->createCategory('cat');
        for ($i = 0; $i < 6; ++$i) {
            $post = $this->createPost('p'.$i, BlogStateEnum::PUBLISHED);
            $post->addCategory($category);
            $this->repository->add($post);
        }
        $draft = $this->createPost('draft', BlogStateEnum::DRAFT);
        $draft->addCategory($category);
        $this->repository->add($draft);

        $chunks = $this->repository->findPostsByCategory($category);
        self::assertCount(2, $chunks);
        self::assertIsArray($chunks[0]);
        self::assertIsArray($chunks[1]);
        self::assertCount(5, $chunks[0]);
        self::assertCount(1, $chunks[1]);

        $withDrafts = $this->repository->findPostsByCategory($category, true);
        self::assertCount(2, $withDrafts);
        self::assertIsArray($withDrafts[0]);
        self::assertIsArray($withDrafts[1]);
        self::assertCount(5, $withDrafts[0]);
        self::assertCount(2, $withDrafts[1]);

        $emptyCategory = $this->createCategory('empty');
        self::assertCount(0, $this->repository->findPostsByCategory($emptyCategory));
    }

    public function testFindRelatedAndRandomPosts(): void
    {
        $category = $this->createCategory('related');
        $current = $this->createPost('current', BlogStateEnum::PUBLISHED);
        $current->addCategory($category);
        $this->repository->add($current);

        $related = $this->createPost('related-one', BlogStateEnum::PUBLISHED);
        $related->addCategory($category);
        $related->setContent('Related content about security and testing');
        $this->repository->add($related);

        $draft = $this->createPost('related-draft', BlogStateEnum::DRAFT);
        $draft->addCategory($category);
        $this->repository->add($draft);

        self::assertCount(1, $this->repository->findRelatedPosts($current, 1));
        self::assertCount(2, $this->repository->findRelatedPosts($current, 2, true));
        self::assertSame([], $this->repository->findRelatedPosts(new Post(), 2));

        $noCategory = $this->createPost('no-category', BlogStateEnum::PUBLISHED);
        $this->repository->add($noCategory);
        self::assertCount(1, $this->repository->findRelatedPosts($noCategory, 1));

        self::assertNotNull($this->repository->findRandomFromLatest(1));
        self::assertNotNull($this->repository->findRandomFromLatest(1, [], true));
        $exclude = [];
        foreach ([$current->getId(), $related->getId(), $draft->getId(), $noCategory->getId()] as $id) {
            if (is_int($id)) {
                $exclude[] = $id;
            }
        }
        self::assertNull($this->repository->findRandomFromLatest(1, $exclude));

        $this->expectException(InvalidArgumentException::class);
        $this->repository->findRandomFromLatest(0);
    }

    public function testFindRelatedRejectsInvalidLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->repository->findRelatedPosts(new Post(), 0);
    }

    public function testDeletingUnmanagedEntityFails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->repository->delete(new Post());
    }

    public function testAddPost(): void
    {
        $post = new Post();
        $post->setName('Test Post');
        $post->setSlug('test-post');
        $post->setContent('Test content');
        $post->setStatus(BlogStateEnum::PUBLISHED);

        $this->repository->add($post);

        self::assertNotNull($post->getId());
        self::assertInstanceOf(DateTimeImmutable::class, $post->getCreatedAt());
        self::assertInstanceOf(DateTimeImmutable::class, $post->getUpdatedAt());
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
        self::assertInstanceOf(Post::class, $found);

        self::assertSame($post->getId(), $found->getId());
        self::assertSame('Test Post', $found->getName());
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

        $publishedPosts = $this->repository->findBy([
            'status' => BlogStateEnum::PUBLISHED,
        ]);

        self::assertCount(1, $publishedPosts);
        self::assertEquals('Published Post', $publishedPosts[0]->getName());
    }

    public function testFaqRepositoryStoresAndFindsFaq(): void
    {
        $post = new Post();
        $post->setName('FAQ Post');
        $post->setSlug('faq-post');
        $post->setContent('Content');
        $post->setStatus(BlogStateEnum::PUBLISHED);
        $this->repository->add($post);

        $faq = new Faq();
        $faq->setQuestion('Question');
        $faq->setAnswer('Answer');
        $faq->setPost($post);

        $repository = new FaqRepository(new TestManagerRegistry($this->entityManager));
        $repository->add($faq);

        self::assertNotNull($faq->getId());
        self::assertSame('Question', $repository->find($faq->getId())?->getQuestion());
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
        self::assertInstanceOf(Post::class, $this->repository->find($id));

        $this->repository->delete($post);

        self::assertNull($this->repository->find($id));
    }

    private function createCategory(string $slug): Category
    {
        $category = new Category();
        $category->setName($slug);
        $category->setSlug($slug);
        new CategoryRepository(new TestManagerRegistry($this->entityManager))->add($category);

        return $category;
    }

    private function createPost(string $slug, BlogStateEnum $status): Post
    {
        $post = new Post();
        $post->setName($slug);
        $post->setSlug($slug);
        $post->setContent('Content for '.$slug);
        $post->setStatus($status);

        return $post;
    }
}
