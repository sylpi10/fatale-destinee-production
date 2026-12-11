<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\SiteImages;
use App\Image\WebpConverter;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\FileField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The single row of the site images: the menu links straight to its edit page.
 *
 * @extends AbstractCrudController<SiteImages>
 */
final class SiteImagesCrudController extends AbstractCrudController
{
    public const string UPLOAD_PATH = 'uploads/site';

    public function __construct(
        private readonly WebpConverter $webpConverter,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return SiteImages::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Accueil et images')
            ->setEntityLabelInPlural('Accueil et images')
            ->setPageTitle(Crud::PAGE_EDIT, 'Accueil et images');
    }

    public function configureActions(Actions $actions): Actions
    {
        $viewOnSite = Action::new('viewOnSite', 'Voir sur le site', 'fa fa-eye')
            ->linkToRoute('app_home')
            ->setHtmlAttributes(['target' => '_blank']);

        return $actions
            ->disable(Action::NEW, Action::DELETE, Action::BATCH_DELETE)
            ->add(Crud::PAGE_EDIT, $viewOnSite)
            ->remove(Crud::PAGE_EDIT, Action::SAVE_AND_RETURN);
    }

    public function configureFields(string $pageName): iterable
    {
        yield $this->imageField('logo', 'Logo', 1024)
            ->setHelp('Au centre de la page d’accueil et en haut à gauche des autres pages. PNG transparent conseillé, carré. Vide : le logo d’origine.');

        yield FormField::addFieldset('Sons du logo')
            ->setHelp('Au clic sur le logo de la page d’accueil (« Aïe ! »…), l’un des deux est joué au hasard. Un seul suffit. Aucun : le navigateur lit les phrases avec sa voix.');
        yield $this->soundField('logoSound1', 'Son 1');
        yield $this->soundField('logoSound2', 'Son 2');

        yield FormField::addFieldset('Page d’accueil')
            ->setHelp('Les deux personnes de chaque côté du logo. Images en hauteur (2 × 3), détourées sur fond transparent (PNG). Vide : l’image d’origine.');
        yield $this->imageField('homeLeftImage', 'Image de gauche', 1600);
        yield TextField::new('homeLeftImageAlt', 'Description de l’image de gauche')
            ->setHelp('Qui est sur l’image, pour les malvoyants et Google (texte alternatif).');
        yield $this->imageField('homeRightImage', 'Image de droite', 1600);
        yield TextField::new('homeRightImageAlt', 'Description de l’image de droite')
            ->setHelp('Qui est sur l’image, pour les malvoyants et Google (texte alternatif).');
        yield TextEditorField::new('homeIntro', 'Texte de présentation')
            ->setNumOfRows(6)
            ->setHelp('Sous le menu de la page d’accueil, avant le bas de page. Laisser une ligne vide entre deux paragraphes. Vide : pas de texte.');
    }

    private function soundField(string $property, string $label): FileField
    {
        return FileField::new($property, $label)
            ->setBasePath(self::UPLOAD_PATH)
            ->setUploadDir('public/'.self::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')
            ->mimeTypes('audio/mpeg,audio/ogg,audio/wav,audio/x-wav,audio/mp4,audio/x-m4a,audio/webm', 'MP3, OGG, WAV, M4A ou WebM uniquement.')
            ->maxSize('5M')
            ->setHelp('MP3 de préférence (lu partout), court, 5 Mo maximum.');
    }

    private function imageField(string $property, string $label, int $maxSize): ImageField
    {
        return ImageField::new($property, $label)
            ->setBasePath(self::UPLOAD_PATH)
            ->setUploadDir('public/'.self::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].webp')
            // Converted to WebP, transparency kept; no point in storing more than shown.
            ->setFormTypeOption('upload_new', $this->webpConverter->withMaxSize($maxSize))
            ->mimeTypes('image/jpeg,image/png,image/gif,image/webp', 'JPEG, PNG, GIF ou WebP uniquement.');
    }
}
