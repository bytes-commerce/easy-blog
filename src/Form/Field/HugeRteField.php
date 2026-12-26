<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Form\Field;

use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\FieldTrait;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\TextEditorType;
use Symfony\Contracts\Translation\TranslatableInterface;
use Webmozart\Assert\Assert;

final class HugeRteField implements FieldInterface
{
    use FieldTrait;

    public const string OPTION_HEIGHT = 'hugeRteHeight';

    public static function new(string $propertyName, TranslatableInterface|string|bool|null $label = null): self
    {
        return (new self())
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setTemplateName('crud/field/text_editor')
            ->setFormType(TextEditorType::class)
            ->addCssClass('field-text_editor')
            ->setDefaultColumns('col-md-9 col-xxl-7')
            ->setCustomOption(self::OPTION_HEIGHT, 420);
    }

    public function setHeight(int $height): self
    {
        Assert::greaterThanEq($height, 120, 'The HugeRTE height must be at least 120px.');

        $this->setCustomOption(self::OPTION_HEIGHT, $height);

        return $this;
    }
}
