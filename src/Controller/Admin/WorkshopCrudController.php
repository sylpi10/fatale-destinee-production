<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Workshop;
use App\Image\WebpConverter;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The single row of the Ateliers page: the menu links straight to its edit page.
 *
 * @extends AbstractCrudController<Workshop>
 */
final class WorkshopCrudController extends AbstractCrudController
{
    public const string UPLOAD_PATH = 'uploads/ateliers';

    public function __construct(
        private readonly WebpConverter $webpConverter,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Workshop::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Ateliers')
            ->setEntityLabelInPlural('Ateliers')
            ->setPageTitle(Crud::PAGE_EDIT, 'Les ateliers');
    }

    public function configureActions(Actions $actions): Actions
    {
        $viewOnSite = Action::new('viewOnSite', 'Voir sur le site', 'fa fa-eye')
            ->linkToRoute('app_workshops')
            ->setHtmlAttributes(['target' => '_blank']);

        return $actions
            ->disable(Action::NEW, Action::DELETE, Action::BATCH_DELETE)
            ->add(Crud::PAGE_EDIT, $viewOnSite)
            ->remove(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre');
        yield TextField::new('subtitle', 'Sous-titre')
            ->setHelp('Facultatif, sous le titre. Par exemple : du Maréchal Fraîcheur.');
        yield TextareaField::new('text', 'Texte')
            ->setNumOfRows(14)
            ->setHelp('Séparer les paragraphes par une ligne vide. Le bouton « S’inscrire » est ajouté en dessous.');
        yield ImageField::new('image', 'Photo')
            ->setBasePath(self::UPLOAD_PATH)
            ->setUploadDir('public/'.self::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].webp')
            ->setFormTypeOption('upload_new', $this->webpConverter)
            ->mimeTypes('image/jpeg,image/png,image/gif,image/webp', 'JPEG, PNG, GIF ou WebP uniquement.')
            ->setHelp('Sous le texte. Vide : la photo d’atelier d’origine.');
        yield TextField::new('imageAlt', 'Description de la photo')
            ->setHelp('Ce que montre la photo, pour les malvoyants et Google (texte alternatif).');
    }
}
