<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints;
use Webmozart\Assert\Assert;

trait SeoDataTrait
{
    #[ORM\Column(length: 255, nullable: true)]
    #[Constraints\Length(max: 120)]
    protected ?string $seoTitle = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Constraints\Length(max: 500)]
    protected ?string $seoDescription = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Constraints\Length(max: 170)]
    protected ?string $seoKeywords = null;

    public function getSeoTitle(): ?string
    {
        return $this->seoTitle;
    }

    public function setSeoTitle(?string $seoTitle): void
    {
        if ($seoTitle !== null) {
            Assert::maxLength($seoTitle, 255, 'SEO title must not exceed 255 characters.');
        }
        $this->seoTitle = $seoTitle;
    }

    public function getSeoDescription(): ?string
    {
        return $this->seoDescription;
    }

    public function setSeoDescription(?string $seoDescription): void
    {
        $this->seoDescription = $seoDescription;
    }

    public function getSeoKeywords(): ?string
    {
        return $this->seoKeywords;
    }

    public function setSeoKeywords(?string $seoKeywords): void
    {
        if ($seoKeywords !== null) {
            Assert::maxLength($seoKeywords, 255, 'SEO keywords must not exceed 255 characters.');
        }
        $this->seoKeywords = $seoKeywords;
    }
}
