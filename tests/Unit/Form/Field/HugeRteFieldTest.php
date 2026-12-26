<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Form\Field;

use BytesCommerce\EasyBlog\Form\Field\HugeRteField;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\TextEditorType;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class HugeRteFieldTest extends TestCase
{
    public function testNewConfiguresHugeRteWidget(): void
    {
        $dto = HugeRteField::new('content', 'Inhalt')->getAsDto();

        self::assertSame(TextEditorType::class, $dto->getFormType());
        self::assertSame('crud/field/text_editor', $dto->getTemplateName());
        self::assertSame(420, $dto->getCustomOption(HugeRteField::OPTION_HEIGHT));
    }

    public function testSetHeightOverridesHeight(): void
    {
        $dto = HugeRteField::new('content')->setHeight(580)->getAsDto();

        self::assertSame(580, $dto->getCustomOption(HugeRteField::OPTION_HEIGHT));
    }

    public function testSetHeightRejectsTooSmallValue(): void
    {
        $this->expectException(InvalidArgumentException::class);

        HugeRteField::new('content')->setHeight(100);
    }
}
