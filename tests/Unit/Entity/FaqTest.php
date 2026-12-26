<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Entity;

use BytesCommerce\EasyBlog\Entity\Faq;
use BytesCommerce\EasyBlog\Entity\Post;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Webmozart\Assert\InvalidArgumentException;

final class FaqTest extends TestCase
{
    public function testFaqLifecycleAndRelations(): void
    {
        $faq = new Faq();
        self::assertSame(Faq::class, (string) $faq);
        $faq->setQuestion('Question');
        $faq->setAnswer('Answer');
        $post = new Post();
        $faq->setPost($post);

        self::assertSame('Question', $faq->getQuestion());
        self::assertSame('Answer', $faq->getAnswer());
        self::assertSame($post, $faq->getPost());
        self::assertSame('Question', (string) $faq);
        self::assertNull($faq->getId());

        $created = new DateTimeImmutable('2026-01-01');
        $updated = new DateTimeImmutable('2026-01-02');
        $faq->setCreatedAt($created);
        $faq->setUpdatedAt($updated);
        self::assertSame($created, $faq->getCreatedAt());
        self::assertSame($updated, $faq->getUpdatedAt());
        $faq->setPost(null);
        self::assertNull($faq->getPost());
    }

    public function testRejectsEmptyQuestionAndAnswer(): void
    {
        $faq = new Faq();
        try {
            $faq->setQuestion('');
            self::fail('Expected empty question to fail');
        } catch (InvalidArgumentException) {
        }

        $this->expectException(InvalidArgumentException::class);
        $faq->setAnswer('');
    }
}
