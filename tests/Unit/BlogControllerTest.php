<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit;

use BytesCommerce\EasyBlog\Controller\BlogController;
use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Enum\BlogStateEnum;
use BytesCommerce\EasyBlog\Repository\CategoryRepositoryInterface;
use BytesCommerce\EasyBlog\Repository\PostRepositoryInterface;
use BytesCommerce\EasyBlog\Service\ContentSanitizer;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Webmozart\Assert\InvalidArgumentException;

final class BlogControllerTest extends TestCase
{
    private PostRepositoryInterface&Stub $postRepository;

    private CategoryRepositoryInterface&Stub $categoryRepository;

    private BlogController $controller;

    protected function setUp(): void
    {
        $this->postRepository = self::createStub(PostRepositoryInterface::class);
        $this->categoryRepository = self::createStub(CategoryRepositoryInterface::class);
        $this->controller = new BlogController(
            $this->postRepository,
            $this->categoryRepository,
            new ArrayAdapter(),
            new ContentSanitizer(),
        );
        $this->controller->setContainer($this->makeContainer());
    }

    public function testShowAllPostsRendersAndRejectsNegativePage(): void
    {
        $post = $this->makePost();
        $this->postRepository->method('findBy')->willReturn([$post]);

        $response = $this->controller->showAllPostsAction(1);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('', $response->getContent());

        $this->expectException(InvalidArgumentException::class);
        $this->controller->showAllPostsAction(-1);
    }

    public function testShowCategoryHandlesMissingAndExistingCategory(): void
    {
        $response = $this->controller->showCategory(null);
        self::assertSame(302, $response->getStatusCode());

        $this->categoryRepository->method('findOneBy')->willReturn(null);
        $response = $this->controller->showCategory('missing');
        self::assertSame(302, $response->getStatusCode());

        $category = new Category();
        $category->setName('Category');
        $category->setSlug('category');
        $this->categoryRepository = self::createStub(CategoryRepositoryInterface::class);
        $this->categoryRepository->method('findOneBy')->willReturn($category);
        $this->postRepository = self::createStub(PostRepositoryInterface::class);
        $this->postRepository->method('findPostsByCategory')->willReturn(new ArrayCollection([[$this->makePost()]]));
        $this->controller = new BlogController(
            $this->postRepository,
            $this->categoryRepository,
            new ArrayAdapter(),
            new ContentSanitizer(),
        );
        $this->controller->setContainer($this->makeContainer());

        $response = $this->controller->showCategory('category', 1);
        self::assertSame(200, $response->getStatusCode());

        $this->expectException(InvalidArgumentException::class);
        $this->controller->showCategory('category', -1);
    }

    public function testShowPostRendersAndModifiesHeadings(): void
    {
        $post = $this->makePost();
        $post->setContent('<h1>Title</h1><h2>Sub</h2><h2>Sub</h2><script>alert(1)</script>');
        $this->postRepository->method('findOneBy')->willReturn($post);

        $response = $this->controller->showPost('post');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('id="title"', (string) $post->getContent());
        self::assertStringContainsString('id="sub-2"', (string) $post->getContent());
        self::assertStringNotContainsString('<script', (string) $post->getContent());
        self::assertSame(302, $this->controller->showPost(null)->getStatusCode());
    }

    public function testShowPostRedirectsWhenMissing(): void
    {
        $this->postRepository->method('findOneBy')->willReturn(null);

        $response = $this->controller->showPost('missing');

        self::assertSame(302, $response->getStatusCode());
    }

    public function testSliderEndpointReturnsJson(): void
    {
        $this->postRepository->method('findBy')->willReturn([$this->makePost()]);

        $response = $this->controller->showPostSliderViaAjaxAction();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('"status":"success"', (string) $response->getContent());
    }

    public function testGetCategoriesCachesResult(): void
    {
        $category = new Category();
        $category->setName('Cached');
        $category->setSlug('cached');
        $categoryRepository = $this->createMock(CategoryRepositoryInterface::class);
        $categoryRepository->expects(self::once())->method('findAll')->willReturn([$category]);
        $controller = new class($this->postRepository, $categoryRepository, new ArrayAdapter(), new ContentSanitizer()) extends BlogController {
            /**
             * @return array<int, Category>
             */
            public function categories(): array
            {
                return $this->getCategories();
            }
        };

        self::assertCount(1, $controller->categories());
        self::assertSame('Cached', $controller->categories()[0]->getName());
        self::assertCount(1, $controller->categories());
    }

    private function makePost(): Post
    {
        $post = new Post();
        $post->setName('Post');
        $post->setSlug('post');
        $post->setStatus(BlogStateEnum::PUBLISHED);

        return $post;
    }

    private function makeContainer(): Container
    {
        $twig = new Environment(new ArrayLoader([
            '@EasyBlog/blog/category/list.html.twig' => '',
            '@EasyBlog/blog/post/view.html.twig' => '',
            '@EasyBlog/blog/post/slider-wrapper.html.twig' => '',
        ]));
        $router = self::createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/beitraege');
        $requestStack = new RequestStack();
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack->push($request);
        $container = new Container();
        $container->set('twig', $twig);
        $container->set('router', $router);
        $container->set('request_stack', $requestStack);

        return $container;
    }
}
