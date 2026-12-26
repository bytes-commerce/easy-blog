<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Repository;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Post;
use Doctrine\Common\Collections\Collection;

/**
 * @extends AbstractServiceRepositoryInterface<Post>
 */
interface PostRepositoryInterface extends AbstractServiceRepositoryInterface
{
    /**
     * @return Collection<int, non-empty-list<Post>>
     */
    public function findPostsByCategory(Category $category, bool $mitEntwuerfen = false): Collection;

    /**
     * @return list<Post>
     */
    public function findRelatedPosts(Post $post, int $limit = 2, bool $mitEntwuerfen = false): array;

    /**
     * @param list<int> $excludeIds
     */
    public function findRandomFromLatest(int $limit = 5, array $excludeIds = [], bool $mitEntwuerfen = false): ?Post;
}
