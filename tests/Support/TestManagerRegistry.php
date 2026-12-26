<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Support;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\AbstractManagerRegistry;

final class TestManagerRegistry extends AbstractManagerRegistry
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct('ORM', [
            'default' => 'connection',
        ], [
            'default' => 'manager',
        ], 'default', 'default');
    }

    protected function getService(string $name): object
    {
        if ($name === 'connection') {
            return $this->entityManager->getConnection();
        }

        return $this->entityManager;
    }

    protected function resetService(string $name): void
    {
    }
}
