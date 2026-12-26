<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class EasyBlogExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        /** @var array{user_entity: string, post_preview_route: string, author_relation: bool, vich_uploader: array{image_path: string, upload_dir: string}, cache: array{enabled: bool, ttl: int}, pagination: array{page_size: int}} $config */
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new YamlFileLoader(
            $container,
            new FileLocator(__DIR__.'/../Resources/config'),
        );
        $loader->load('services.yaml');

        $container->setParameter('easy_blog.user.entity', $config['user_entity']);
        $container->setParameter('easy_blog.post_preview_route', $config['post_preview_route']);
        $container->setParameter('easy_blog.author_relation', $config['author_relation']);
        $container->setParameter('easy_blog.vich_uploader', $config['vich_uploader']);
        $container->setParameter('easy_blog.vich_uploader.upload_dir', $config['vich_uploader']['upload_dir']);
        $container->setParameter('easy_blog.vich_uploader.image_path', $config['vich_uploader']['image_path']);
        $container->setParameter('easy_blog.cache', $config['cache']);
        $container->setParameter('easy_blog.pagination', $config['pagination']);
    }

    public function getAlias(): string
    {
        return 'easy_blog';
    }
}
