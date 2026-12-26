<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Controller\Backend;

use BytesCommerce\EasyBlog\Controller\Backend\CategoryCrudController;
use BytesCommerce\EasyBlog\Controller\Backend\FaqCrudController;
use BytesCommerce\EasyBlog\Controller\Backend\PostCrudController;
use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Faq;
use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Service\ContentSanitizer;
use BytesCommerce\EasyBlog\Service\PostImageStorage;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\UnitOfWork;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionMethod;
use SplFileInfo;
use stdClass;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webmozart\Assert\InvalidArgumentException;

final class CrudControllersTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/easy-blog-crud-'.bin2hex(random_bytes(6));
        mkdir($this->projectDir.'/public/uploads', 0777, true);
    }

    protected function tearDown(): void
    {
        if (! is_dir($this->projectDir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->projectDir, FilesystemIterator::SKIP_DOTS),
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
        rmdir($this->projectDir);
    }

    public function testPostCrudControllerConfiguresAndPersistsSanitizedContent(): void
    {
        $controller = $this->makePostController();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $entityManager->expects(self::once())->method('flush');

        self::assertSame(Post::class, PostCrudController::getEntityFqcn());
        self::assertInstanceOf(Post::class, $controller->createEntity(Post::class));
        self::assertInstanceOf(Crud::class, $controller->configureCrud(Crud::new()));
        self::assertNotEmpty(iterator_to_array($controller->configureFields('index')));
        self::assertInstanceOf(Actions::class, $controller->configureActions(Actions::new()));

        $post = new Post();
        $post->setName('Name');
        $post->setSlug('slug');
        $post->setContent('<h1>Title</h1><script>alert(1)</script><div class="ql-code-block-container"><p>code</p></div>');
        $post->setCredits('<em>credit</em><script>alert(1)</script>');

        $controller->persistEntity($entityManager, $post);

        self::assertStringNotContainsString('<script', (string) $post->getContent());
        self::assertStringContainsString('<h2>Title</h2>', (string) $post->getContent());
        self::assertStringContainsString('<pre', (string) $post->getContent());
        self::assertStringNotContainsString('<script', (string) $post->getCredits());
    }

    public function testPostCrudUpdateSanitizesAndDeletesReplacedImage(): void
    {
        $oldFile = $this->projectDir.'/public/uploads/old.jpg';
        file_put_contents($oldFile, 'image');

        $controller = $this->makePostController();
        $uow = self::createStub(UnitOfWork::class);
        $uow->method('getOriginalEntityData')->willReturn([
            'image' => 'old.jpg',
        ]);
        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($uow);

        $post = new Post();
        $post->setName('Name');
        $post->setSlug('slug');
        $post->setImage('new.jpg');
        $post->setContent('<p>Safe</p>');

        $controller->updateEntity($entityManager, $post);

        self::assertFileDoesNotExist($oldFile);
        self::assertNotNull($post->getUpdatedAt());
    }

    public function testPostCrudRejectsWrongEntityType(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ReflectionMethod(PostCrudController::class, 'persistEntity')->invoke($this->makePostController(), self::createStub(EntityManagerInterface::class), new stdClass());
    }

    public function testCategoryCrudControllerConfiguresPersistsAndUpdates(): void
    {
        $translator = self::createStub(TranslatorInterface::class);
        $controller = new CategoryCrudController($translator, new ContentSanitizer());

        self::assertSame(Category::class, CategoryCrudController::getEntityFqcn());
        self::assertInstanceOf(Crud::class, $controller->configureCrud(Crud::new()));
        self::assertNotEmpty(iterator_to_array($controller->configureFields('index')));

        $entityManager = self::createStub(EntityManagerInterface::class);
        $category = new Category();
        $category->setName('Category');
        $category->setSlug('category');
        $category->setDescription('<script>alert(1)</script><p>ok</p>');
        $category->setBottomDescription('<script>alert(1)</script><p>bottom</p>');

        $controller->persistEntity($entityManager, $category);
        self::assertStringNotContainsString('<script', $category->getDescription() ?? '');
        self::assertStringNotContainsString('<script', $category->getBottomDescription() ?? '');

        $category->setBottomDescription('<p>updated</p>');
        $controller->updateEntity($entityManager, $category);
        self::assertStringContainsString('updated', $category->getBottomDescription() ?? '');
    }

    public function testCategoryCrudRejectsWrongEntityType(): void
    {
        $controller = new CategoryCrudController(self::createStub(TranslatorInterface::class), new ContentSanitizer());

        $this->expectException(InvalidArgumentException::class);
        new ReflectionMethod(CategoryCrudController::class, 'updateEntity')->invoke($controller, self::createStub(EntityManagerInterface::class), new stdClass());
    }

    public function testFaqCrudControllerConfiguresPersistsAndUpdates(): void
    {
        $controller = new FaqCrudController(new ContentSanitizer());

        self::assertSame(Faq::class, FaqCrudController::getEntityFqcn());
        self::assertInstanceOf(Crud::class, $controller->configureCrud(Crud::new()));
        self::assertNotEmpty(iterator_to_array($controller->configureFields('index')));

        $entityManager = self::createStub(EntityManagerInterface::class);
        $faq = new Faq();
        $faq->setQuestion('Question');
        $faq->setAnswer('<script>alert(1)</script><p>Answer</p>');

        $controller->persistEntity($entityManager, $faq);
        self::assertStringNotContainsString('<script', $faq->getAnswer() ?? '');

        $faq->setAnswer('<p>Updated</p>');
        $controller->updateEntity($entityManager, $faq);
        self::assertSame('<p>Updated</p>', $faq->getAnswer());
    }

    public function testFaqCrudRejectsWrongEntityType(): void
    {
        $controller = new FaqCrudController(new ContentSanitizer());

        $this->expectException(InvalidArgumentException::class);
        new ReflectionMethod(FaqCrudController::class, 'persistEntity')->invoke($controller, self::createStub(EntityManagerInterface::class), new stdClass());
    }

    private function makePostController(): PostCrudController
    {
        return new PostCrudController(
            translator: self::createStub(TranslatorInterface::class),
            contentSanitizer: new ContentSanitizer(),
            imageStorage: new PostImageStorage($this->projectDir, 'public/uploads/'),
            postPreviewRoute: 'blog.post',
            uploadDir: 'public/uploads/',
            imagePath: '/uploads/',
        );
    }
}
