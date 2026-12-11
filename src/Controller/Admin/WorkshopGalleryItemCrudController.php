<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\WorkshopGalleryItem;
use App\Image\WebpConverter;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Only used to edit the gallery inside the form of the Ateliers page.
 *
 * @extends AbstractCrudController<WorkshopGalleryItem>
 */
final class WorkshopGalleryItemCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly WebpConverter $webpConverter,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return WorkshopGalleryItem::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre')->setColumns(10);
        yield TextField::new('author', 'Auteur')->setColumns(5)->setHelp('Facultatif.');
        yield TextField::new('place', 'Lieu')->setColumns(5)->setHelp('Facultatif.');
        yield ImageField::new('image', 'Image')
            ->setBasePath(WorkshopCrudController::UPLOAD_PATH)
            ->setUploadDir('public/'.WorkshopCrudController::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].webp')
            ->setFormTypeOption('upload_new', $this->webpConverter)
            ->mimeTypes('image/jpeg,image/png,image/gif,image/webp', 'JPEG, PNG, GIF ou WebP uniquement.')
            ->maxSize('20M')
            ->setHelp('Convertie en WebP.');
        yield IntegerField::new('position', 'Ordre');
    }
}
