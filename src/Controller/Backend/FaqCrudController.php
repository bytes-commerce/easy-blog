<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Controller\Backend;

use BytesCommerce\EasyBlog\Entity\Faq;
use BytesCommerce\EasyBlog\Form\Field\HugeRteField;
use BytesCommerce\EasyBlog\Service\ContentSanitizer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Webmozart\Assert\Assert;

/**
 * @extends AbstractCrudController<Faq>
 */
class FaqCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly ContentSanitizer $contentSanitizer,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Faq::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)
            ->setEntityLabelInSingular(self::trans('blog.faq.entity.singular'))
            ->setEntityLabelInPlural(self::trans('blog.faq.entity.plural'))
            ->setFormThemes(['@!EasyAdmin/crud/form_theme.html.twig', '@EasyBlog/form_theme_blog.html.twig']);
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        Assert::isInstanceOf($entityInstance, Faq::class, 'Expected a Faq entity.');
        $this->sanitizeFaq($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        Assert::isInstanceOf($entityInstance, Faq::class, 'Expected a Faq entity.');
        $this->sanitizeFaq($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'ID')->hideOnForm();

        yield FormField::addColumn('col-sm-12');
        yield FormField::addFieldset(self::trans('blog.fieldset.faq'), 'fa fa-info');
        yield TextField::new('question', self::trans('blog.field.question'))
            ->setColumns('col-sm-12')
            ->setFormTypeOption('attr.maxlength', 255)
            ->setHelp(self::trans('blog.help.question'));

        yield HugeRteField::new('answer', self::trans('blog.field.answer'))
            ->setColumns('col-sm-12')
            ->setHeight(300)
            ->setHelp(self::trans('blog.help.answer'));
    }

    private function sanitizeFaq(Faq $entityInstance): void
    {
        $entityInstance->setAnswer($this->contentSanitizer->sanitize($entityInstance->getAnswer() ?? ''));
    }
}
