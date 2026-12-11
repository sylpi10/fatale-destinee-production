<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\WorkshopGallery;
use App\Image\WebpConverter;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Only used to edit the galleries inside the form of the Ateliers page.
 *
 * @extends AbstractCrudController<WorkshopGallery>
 */
final class WorkshopGalleryCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly WebpConverter $webpConverter,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return WorkshopGallery::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre')->setColumns(10);
        yield TextField::new('author', 'Auteur')->setColumns(5)->setHelp('Facultatif.');
        yield TextField::new('place', 'Lieu')->setColumns(5)->setHelp('Facultatif.');
        yield DateField::new('date', 'Date')->setColumns(5)->setHelp('Facultatif.');
        yield ImageField::new('images', 'Images')
            // Not required by EasyAdmin (NOT NULL column); the entity asks for at least one.
            ->setRequired(false)
            ->setBasePath(WorkshopCrudController::UPLOAD_PATH)
            ->setUploadDir('public/'.WorkshopCrudController::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].webp')
            ->setFormTypeOption('multiple', true)
            ->setFormTypeOption('upload_new', $this->webpConverter)
            ->mimeTypes('image/jpeg,image/png,image/gif,image/webp', 'JPEG, PNG, GIF ou WebP uniquement.')
            ->maxSize('30M')
            ->setHelp('Le carrousel de la galerie, dans l’ordre d’envoi. Plusieurs images possibles (Ctrl ou Maj pour en choisir plusieurs). Converties en WebP.');
        yield IntegerField::new('position', 'Ordre');
    }
}
