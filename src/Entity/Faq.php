<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Entity;

use BytesCommerce\EasyBlog\Repository\FaqRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Stringable;
use Webmozart\Assert\Assert;

#[ORM\Entity(repositoryClass: FaqRepository::class)]
#[ORM\Table(name: 'bytes_commerce_blog_faq')]
class Faq implements TimeAwareInterface, Stringable
{
    use TimeAwareTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'faqs')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Post $post = null;

    #[ORM\Column(length: 255)]
    private ?string $question = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $answer = null;

    public function __construct()
    {
        $this->created_at = new DateTimeImmutable();
        $this->updated_at = new DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->question ?? self::class;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPost(): ?Post
    {
        return $this->post;
    }

    public function setPost(?Post $post): static
    {
        $this->post = $post;

        return $this;
    }

    public function getQuestion(): ?string
    {
        return $this->question;
    }

    public function setQuestion(string $question): static
    {
        Assert::stringNotEmpty($question, 'FAQ question must not be empty.');
        Assert::maxLength($question, 255, 'FAQ question must not exceed 255 characters.');
        $this->question = $question;

        return $this;
    }

    public function getAnswer(): ?string
    {
        return $this->answer;
    }

    public function setAnswer(string $answer): static
    {
        Assert::stringNotEmpty($answer, 'FAQ answer must not be empty.');
        $this->answer = $answer;

        return $this;
    }
}
