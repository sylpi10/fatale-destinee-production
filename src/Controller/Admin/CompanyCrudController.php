<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Company;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The single company row: the menu links straight to its edit page.
 *
 * @extends AbstractCrudController<Company>
 */
final class CompanyCrudController extends AbstractCrudController
{
    /** Portraits of the members (see UserCrudController). */
    public const string UPLOAD_PATH = 'uploads/compagnie';

    public static function getEntityFqcn(): string
    {
        return Company::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Compagnie')
            ->setEntityLabelInPlural('Compagnie')
            ->setPageTitle(Crud::PAGE_EDIT, 'La compagnie');
    }

    public function configureActions(Actions $actions): Actions
    {
        $viewOnSite = Action::new('viewOnSite', 'Voir sur le site', 'fa fa-eye')
            ->linkToRoute('app_company')
            ->setHtmlAttributes(['target' => '_blank']);
        $viewLegalNotice = Action::new('viewLegalNotice', 'Voir les mentions légales', 'fa fa-scale-balanced')
            ->linkToRoute('app_legal')
            ->setHtmlAttributes(['target' => '_blank']);

        return $actions
            ->disable(Action::NEW, Action::DELETE, Action::BATCH_DELETE)
            ->add(Crud::PAGE_EDIT, $viewOnSite)
            ->add(Crud::PAGE_EDIT, $viewLegalNotice)
            ->remove(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextareaField::new('presentation', 'Présentation')
            ->setNumOfRows(14)
            ->setHelp('Séparer les paragraphes par une ligne vide.');

        yield FormField::addFieldset('Mentions légales')
            ->setHelp('Informations obligatoires de la page « Mentions légales ». Une ligne vide n’est pas affichée.');
        yield TextField::new('legalForm', 'Forme juridique')
            ->hideOnIndex()
            ->setHelp('Par exemple : association loi 1901.');
        yield TextField::new('registrationNumber', 'SIRET ou n° RNA')
            ->hideOnIndex()
            ->setHelp('Le SIRET (14 chiffres), ou le numéro RNA (W…) d’une association sans SIRET.');
        yield TextareaField::new('address', 'Adresse du siège')
            ->hideOnIndex()
            ->setNumOfRows(3);
        yield TextField::new('publicationDirector', 'Directeur·rice de la publication')
            ->hideOnIndex()
            ->setHelp('Nom de la personne responsable du contenu du site, en général le ou la président·e.');
    }
}
