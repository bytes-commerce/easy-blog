<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\DependencyInjection;

use BytesCommerce\EasyBlog\Controller\Backend\CategoryCrudController;
use BytesCommerce\EasyBlog\Controller\Backend\FaqCrudController;
use BytesCommerce\EasyBlog\Controller\Backend\PostCrudController;
use BytesCommerce\EasyBlog\DependencyInjection\Compiler\AddEasyAdminControllersPass;
use BytesCommerce\EasyBlog\DependencyInjection\Configuration;
use BytesCommerce\EasyBlog\DependencyInjection\EasyBlogExtension;
use BytesCommerce\EasyBlog\EasyBlogBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class EasyBlogBundleTest extends TestCase
{
    public function testExtensionLoadsDefaultsAndCustomConfiguration(): void
    {
        $extension = new EasyBlogExtension();
        $container = new ContainerBuilder();

        $extension->load([[
            'user_entity' => 'App\\Entity\\CustomUser',
            'post_preview_route' => 'custom_preview',
            'author_relation' => true,
            'vich_uploader' => [
                'image_path' => '/media/',
                'upload_dir' => 'public/media/',
            ],
        ]], $container);

        self::assertSame('easy_blog', $extension->getAlias());
        self::assertSame('App\\Entity\\CustomUser', $container->getParameter('easy_blog.user.entity'));
        self::assertSame('custom_preview', $container->getParameter('easy_blog.post_preview_route'));
        self::assertTrue($container->getParameter('easy_blog.author_relation'));
        self::assertSame('public/media/', $container->getParameter('easy_blog.vich_uploader.upload_dir'));
        self::assertSame('/media/', $container->getParameter('easy_blog.vich_uploader.image_path'));
        self::assertTrue($container->hasDefinition(PostCrudController::class));
        self::assertTrue($container->hasDefinition(CategoryCrudController::class));
        self::assertTrue($container->hasDefinition(FaqCrudController::class));
    }

    public function testConfigurationDefaults(): void
    {
        $processor = new Processor();
        /** @var array{user_entity: string, post_preview_route: string, author_relation: bool, vich_uploader: array{image_path: string, upload_dir: string}, cache: array{enabled: bool, ttl: int}, pagination: array{page_size: int}} $config */
        $config = $processor->processConfiguration(new Configuration(), []);

        self::assertSame('App\\Entity\\User', $config['user_entity']);
        self::assertSame('website_blog_article', $config['post_preview_route']);
        self::assertFalse($config['author_relation']);
        self::assertSame('public/uploads/', $config['vich_uploader']['upload_dir']);
        self::assertSame(7200, $config['cache']['ttl']);
        self::assertSame(5, $config['pagination']['page_size']);

        self::assertNotNull((new Configuration())->getConfigTreeBuilder());
    }

    public function testCompilerPassTagsExistingControllersOnly(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(PostCrudController::class, new Definition(PostCrudController::class));
        $pass = new AddEasyAdminControllersPass();

        $pass->process($container);

        self::assertTrue($container->getDefinition(PostCrudController::class)->hasTag('easyadmin.controller'));
        self::assertFalse($container->hasDefinition(CategoryCrudController::class));
    }

    public function testBundleRegistersCompilerPassAndReturnsPath(): void
    {
        $bundle = new EasyBlogBundle();
        $container = new ContainerBuilder();

        $bundle->build($container);

        self::assertSame(dirname(__DIR__, 3).'/src', $bundle->getPath());
        $passes = $container->getCompilerPassConfig()->getBeforeOptimizationPasses();
        self::assertNotEmpty(array_filter($passes, static fn (object $pass): bool => $pass instanceof AddEasyAdminControllersPass));
    }
}
