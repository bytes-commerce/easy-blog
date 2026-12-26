<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Repository;

use BytesCommerce\EasyBlog\Entity\Category;
use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Enum\BlogStateEnum;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\Persistence\ManagerRegistry;
use Webmozart\Assert\Assert;

/**
 * @extends AbstractServiceRepository<Post>
 */
final class PostRepository extends AbstractServiceRepository implements PostRepositoryInterface
{
    /**
     * @var list<string>
     */
    private const array SIMILARITY_STOPWORDS = [
        'aber', 'alle', 'allen', 'aller', 'alles', 'also', 'andere', 'anderen', 'auch', 'beim', 'bereits',
        'damit', 'dann', 'dass', 'diese', 'diesem', 'diesen', 'dieser', 'dieses', 'doch', 'durch', 'eine',
        'einem', 'einen', 'einer', 'eines', 'einfach', 'gegen', 'haben', 'hier', 'ihre', 'ihren', 'ihrer',
        'kann', 'können', 'mehr', 'muss', 'müssen', 'nach', 'nicht', 'noch', 'oder', 'ohne', 'sehr', 'sein',
        'seine', 'seinen', 'seiner', 'sich', 'sind', 'soll', 'sollen', 'sondern', 'über', 'unter', 'vom',
        'von', 'vor', 'wenn', 'werden', 'wird', 'wieder', 'zwischen', 'about', 'been', 'could', 'does',
        'from', 'have', 'into', 'like', 'make', 'more', 'most', 'only', 'over', 'should', 'some', 'such',
        'than', 'that', 'their', 'them', 'then', 'there', 'they', 'this', 'very', 'what', 'when', 'which',
        'will', 'with', 'would', 'your',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    /**
     * @return Collection<int, non-empty-list<Post>>
     */
    public function findPostsByCategory(Category $category, bool $mitEntwuerfen = false): Collection
    {
        $query = $this->createQueryBuilder('p')
            ->leftJoin('p.categories', 'c')
            ->where('c.id = :category')
            ->setParameter('category', $category->getId());

        if (! $mitEntwuerfen) {
            $query->andWhere('p.status = :status')
                ->setParameter('status', BlogStateEnum::PUBLISHED);
        }

        $query->orderBy('p.updated_at', 'DESC');

        /** @var list<Post> $result */
        $result = $query->getQuery()->getResult();

        return new ArrayCollection(array_chunk($result, 5));
    }

    /**
     * @return list<Post>
     */
    public function findRelatedPosts(Post $post, int $limit = 2, bool $mitEntwuerfen = false): array
    {
        Assert::positiveInteger($limit, 'Related posts limit must be positive.');

        if ($post->getId() === null) {
            return [];
        }

        $query = $this->createQueryBuilder('p')
            ->distinct()
            ->where('p.id != :currentId')
            ->setParameter('currentId', $post->getId())
            ->orderBy('p.created_at', 'DESC');

        if (! $mitEntwuerfen) {
            $query->andWhere('p.status = :status')
                ->setParameter('status', BlogStateEnum::PUBLISHED);
        }

        $categories = $post->getCategories()->toArray();
        if ($categories !== []) {
            $query->innerJoin('p.categories', 'c')
                ->andWhere('c IN (:categories)')
                ->setParameter('categories', $categories);
        }

        /** @var list<Post> $candidates */
        $candidates = $query->getQuery()->getResult();

        if ($categories === []) {
            return array_slice($candidates, 0, $limit);
        }

        $currentTokens = $this->weightedTokens($post);
        $scores = [];
        foreach ($candidates as $candidate) {
            $scores[spl_object_id($candidate)] = $this->similarity($currentTokens, $this->weightedTokens($candidate));
        }

        usort($candidates, static function (Post $a, Post $b) use ($scores): int {
            $scoreComparison = $scores[spl_object_id($b)] <=> $scores[spl_object_id($a)];
            if ($scoreComparison !== 0) {
                return $scoreComparison;
            }

            return ($b->getCreatedAt()?->getTimestamp() ?? 0) <=> ($a->getCreatedAt()?->getTimestamp() ?? 0);
        });

        return array_slice($candidates, 0, $limit);
    }

    /**
     * @param list<int> $excludeIds
     */
    public function findRandomFromLatest(int $limit = 5, array $excludeIds = [], bool $mitEntwuerfen = false): ?Post
    {
        Assert::positiveInteger($limit, 'Random posts limit must be positive.');
        Assert::allPositiveInteger($excludeIds, 'Excluded post ids must be positive integers.');
        $query = $this->createQueryBuilder('p')
            ->orderBy('p.created_at', 'DESC')
            ->setMaxResults(max(1, $limit));

        if (! $mitEntwuerfen) {
            $query->andWhere('p.status = :status')
                ->setParameter('status', BlogStateEnum::PUBLISHED);
        }

        if ($excludeIds !== []) {
            $query->andWhere('p.id NOT IN (:excludeIds)')
                ->setParameter('excludeIds', $excludeIds);
        }

        /** @var list<Post> $candidates */
        $candidates = $query->getQuery()->getResult();
        if ($candidates === []) {
            return null;
        }

        return $candidates[array_rand($candidates)];
    }

    /**
     * @return array<string, int>
     */
    private function weightedTokens(Post $post): array
    {
        $tokens = [];
        $this->addTokens($tokens, $post->getName(), 3);
        $this->addTokens($tokens, $post->getSeoTitle(), 3);
        $this->addTokens($tokens, $post->getSeoKeywords(), 2);
        $this->addTokens($tokens, $post->getExcerpt(), 1);
        $content = strip_tags((string) $post->getContent());
        $this->addTokens($tokens, mb_substr($content, 0, 2500), 1);

        return $tokens;
    }

    /**
     * @param array<string, int> $tokens
     */
    private function addTokens(array &$tokens, ?string $text, int $weight): void
    {
        Assert::positiveInteger($weight, 'Token weight must be positive.');
        if ($text === null || trim($text) === '') {
            return;
        }

        $parts = preg_split('/[^a-z0-9äöüß]+/u', mb_strtolower($text), -1, \PREG_SPLIT_NO_EMPTY);
        if ($parts === false) {
            return;
        }

        foreach ($parts as $token) {
            if (ctype_digit($token) || mb_strlen($token) < 4 || in_array($token, self::SIMILARITY_STOPWORDS, true)) {
                continue;
            }

            $tokens[$token] = max($tokens[$token] ?? 0, $weight);
        }
    }

    /**
     * @param array<string, int> $a
     * @param array<string, int> $b
     */
    private function similarity(array $a, array $b): float
    {
        if ($a === [] || $b === []) {
            return 0.0;
        }

        $common = 0;
        $union = 0;
        foreach ($a + $b as $token => $unused) {
            $weightA = $a[$token] ?? 0;
            $weightB = $b[$token] ?? 0;
            $common += min($weightA, $weightB);
            $union += max($weightA, $weightB);
        }

        return $union > 0 ? $common / $union : 0.0;
    }
}
