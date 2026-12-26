<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Entity;

use BytesCommerce\EasyBlog\Enum\BlogStateEnum;
use BytesCommerce\EasyBlog\Repository\PostRepository;
use BytesCommerce\EasyBlog\Service\HtmlHeadingSanitizer;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints;
use Webmozart\Assert\Assert;

#[ORM\Entity(repositoryClass: PostRepository::class)]
#[ORM\Table(name: 'bytes_commerce_blog_post')]
class Post implements TimeAwareInterface
{
    use TimeAwareTrait;
    use SeoDataTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Constraints\Length(max: 255)]
    #[Constraints\Regex(pattern: '/^(?!\/)/', message: 'Der Slug darf nicht mit "/" beginnen.')]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $content = null;

    /**
     * @var Collection<int, Category>
     */
    #[ORM\ManyToMany(targetEntity: Category::class, inversedBy: 'posts')]
    #[ORM\JoinTable(name: 'bytes_commerce_blog_post_category')]
    #[ORM\JoinColumn(name: 'post_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'category_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $categories;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $excerpt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $credits = null;

    #[ORM\Column(nullable: true)]
    private ?int $access_counter = null;

    /**
     * @var Collection<int, Faq>
     */
    #[ORM\OneToMany(targetEntity: Faq::class, mappedBy: 'post', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $faqs;

    #[ORM\Column(type: Types::INTEGER, enumType: BlogStateEnum::class)]
    private BlogStateEnum $status;

    #[ORM\Column(type: Types::BOOLEAN, options: [
        'default' => false,
    ])]
    private bool $hideOnHomepage = false;

    /**
     * @var Collection<int, AuthorAwareInterface>
     */
    #[ORM\ManyToMany(targetEntity: AuthorAwareInterface::class)]
    #[ORM\JoinTable(name: 'bytes_commerce_blog_post_user')]
    #[ORM\JoinColumn(name: 'post_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'user_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private ?Collection $users;

    public function __construct()
    {
        $this->categories = new ArrayCollection();
        $this->faqs = new ArrayCollection();
        $this->users = new ArrayCollection();
        $this->status = BlogStateEnum::DRAFT;
        $this->created_at = new DateTimeImmutable();
        $this->updated_at = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        Assert::stringNotEmpty($name, 'Post name must not be empty.');
        Assert::maxLength($name, 255, 'Post name must not exceed 255 characters.');
        $this->name = $name;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        Assert::stringNotEmpty($slug, 'Post slug must not be empty.');
        Assert::maxLength($slug, 255, 'Post slug must not exceed 255 characters.');
        Assert::regex($slug, '/^(?!\/)/', 'Post slug must not start with a slash.');
        $this->slug = $slug;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content !== null ? HtmlHeadingSanitizer::downgradeH1ToH2($this->content) : null;
    }

    public function setContent(string $content): static
    {
        $this->content = HtmlHeadingSanitizer::downgradeH1ToH2($content);

        return $this;
    }

    /**
     * @return Collection<int, AuthorAwareInterface>
     */
    public function getUsers(): Collection
    {
        return $this->users ??= new ArrayCollection();
    }

    public function addUser(AuthorAwareInterface $user): static
    {
        if (! $this->getUsers()->contains($user)) {
            $this->getUsers()->add($user);
        }

        return $this;
    }

    public function removeUser(AuthorAwareInterface $user): static
    {
        $this->getUsers()->removeElement($user);

        return $this;
    }

    public function isHideOnHomepage(): bool
    {
        return $this->hideOnHomepage;
    }

    public function setHideOnHomepage(bool $hideOnHomepage): void
    {
        $this->hideOnHomepage = $hideOnHomepage;
    }

    /**
     * @return Collection<int, Category>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): static
    {
        if (! $this->categories->contains($category)) {
            $this->categories->add($category);
        }

        return $this;
    }

    public function removeCategory(Category $category): static
    {
        $this->categories->removeElement($category);

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        if ($image !== null) {
            Assert::maxLength($image, 255, 'Post image must not exceed 255 characters.');
        }
        $this->image = $image;

        return $this;
    }

    public function getExcerpt(): ?string
    {
        return $this->excerpt;
    }

    public function setExcerpt(string $excerpt): static
    {
        $this->excerpt = $excerpt;

        return $this;
    }

    public function getCredits(): ?string
    {
        return $this->credits;
    }

    public function setCredits(?string $credits): static
    {
        $this->credits = $credits;

        return $this;
    }

    public function getAccessCounter(): ?int
    {
        return $this->access_counter;
    }

    public function setAccessCounter(?int $access_counter): static
    {
        if ($access_counter !== null) {
            Assert::greaterThanEq($access_counter, 0, 'Access counter must not be negative.');
        }
        $this->access_counter = $access_counter;

        return $this;
    }

    /**
     * @return Collection<int, Faq>
     */
    public function getFaqs(): Collection
    {
        return $this->faqs;
    }

    public function addFaq(Faq $faq): static
    {
        if (! $this->faqs->contains($faq)) {
            $this->faqs->add($faq);
            $faq->setPost($this);
        }

        return $this;
    }

    public function removeFaq(Faq $faq): static
    {
        if ($this->faqs->removeElement($faq)) {
            if ($faq->getPost() === $this) {
                $faq->setPost(null);
            }
        }

        return $this;
    }

    public function getStatus(): BlogStateEnum
    {
        return $this->status;
    }

    public function setStatus(BlogStateEnum $status): void
    {
        $this->status = $status;
    }
}
