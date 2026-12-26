<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog;

use BytesCommerce\EasyBlog\DependencyInjection\Compiler\AddEasyAdminControllersPass;
use Doctrine\Bundle\DoctrineBundle\DependencyInjection\Compiler\DoctrineOrmMappingsPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class EasyBlogBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new AddEasyAdminControllersPass());

        if (class_exists(DoctrineOrmMappingsPass::class)) {
            $container->addCompilerPass(
                DoctrineOrmMappingsPass::createAttributeMappingDriver(
                    ['BytesCommerce\EasyBlog\Entity'],
                    [__DIR__ . '/Entity'],
                ),
            );
        }
    }

    public function getPath(): string
    {


        return __DIR__;
    }
}
