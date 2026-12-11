<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Workshop;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Asset;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The single row of the Ateliers page: the menu links straight to its edit page.
 *
 * @extends AbstractCrudController<Workshop>
 */
final class WorkshopCrudController extends AbstractCrudController
{
    /** Images of the galleries (see WorkshopGalleryCrudController). */
    public const string UPLOAD_PATH = 'uploads/ateliers';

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
        yield CollectionField::new('galleries', 'Galeries')
            ->setHelp('Sous le texte, dans l’ordre choisi. Chacune avec son titre, son auteur, son lieu et ses images, en carrousel. Aucune : pas de galerie.')
            ->useEntryCrudForm(WorkshopGalleryCrudController::class)
            // The image picker of the entries needs the scripts EasyAdmin only loads for a top-level ImageField.
            ->addJsFiles(Asset::fromEasyAdminAssetPackage('field-image.js'), Asset::fromEasyAdminAssetPackage('field-file-upload.js'))
            ->allowAdd()
            ->allowDelete();
    }
}
