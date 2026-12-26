<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Controller\Backend;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController as BaseAbstractCrudController;
use function Symfony\Component\Translation\t;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * @template TEntity of object
 *
 * @extends BaseAbstractCrudController<TEntity>
 */
abstract class AbstractCrudController extends BaseAbstractCrudController
{
    /**
     * @param array<string, mixed> $parameters
     */
    protected static function trans(string $message, array $parameters = []): TranslatableMessage
    {
        return t($message, $parameters, 'EasyBlogBundle');
    }
}
