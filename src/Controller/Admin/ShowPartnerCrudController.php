<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\ShowPartner;
use App\Image\WebpConverter;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Only used to edit the partners inside the form of a show.
 *
 * @extends AbstractCrudController<ShowPartner>
 */
final class ShowPartnerCrudController extends AbstractCrudController
{
    /** Logos are shown about 80 px high: 600 px is plenty, even on a high-density screen. */
    public const int LOGO_MAX_SIZE = 600;

    public function __construct(
        private readonly WebpConverter $webpConverter,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return ShowPartner::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Nom du partenaire')
            ->setColumns(10)
            ->setHelp('Ex. : Région Occitanie. Lu à la place du logo par les lecteurs d’écran et Google (texte alternatif).');
        yield ImageField::new('logo', 'Logo')
            ->setBasePath(ShowCrudController::UPLOAD_PATH)
            ->setUploadDir('public/'.ShowCrudController::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].webp')
            ->setFormTypeOption('upload_new', $this->webpConverter->withMaxSize(self::LOGO_MAX_SIZE))
            ->mimeTypes('image/jpeg,image/png,image/gif,image/webp', 'JPEG, PNG, GIF ou WebP uniquement.')
            ->maxSize('20M')
            ->setHelp('Converti en WebP et réduit à 600 px. PNG à fond transparent de préférence.');
        // A text field, not a native picker alone: a picker can't be left empty (it always sends #000000).
        // assets/admin.js puts a picker next to it, kept in sync.
        yield TextField::new('logoBackground', 'Fond du logo')
            ->setColumns(4)
            ->setHtmlAttributes(['data-color-picker' => true, 'placeholder' => '#141414', 'maxlength' => 7])
            ->setHelp('Facultatif. Pour un logo blanc ou gris sur fond transparent, qui ne se verrait pas sur le papier du site. Vide : pas de fond.');
        yield IntegerField::new('position', 'Ordre');
    }
}
