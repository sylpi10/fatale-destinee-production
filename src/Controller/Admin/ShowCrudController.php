<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Show;
use App\Image\WebpConverter;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FileField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/**
 * @extends AbstractCrudController<Show>
 */
final class ShowCrudController extends AbstractCrudController
{
    public const string UPLOAD_PATH = 'uploads/spectacles';

    public function __construct(
        private readonly WebpConverter $webpConverter,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Show::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Spectacle')
            ->setEntityLabelInPlural('Spectacles')
            ->setDefaultSort(['position' => 'ASC', 'title' => 'ASC'])
            ->setSearchFields(['title', 'genre', 'member.firstName', 'member.lastName']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $viewOnSite = Action::new('viewOnSite', 'Voir sur le site', 'fa fa-eye')
            ->linkToRoute('app_show', static fn (Show $show): array => ['slug' => $show->getSlug()])
            ->setHtmlAttributes(['target' => '_blank'])
            ->displayIf(static fn (Show $show): bool => $show->isPublished());

        return $actions
            ->add(Crud::PAGE_INDEX, $viewOnSite)
            ->add(Crud::PAGE_EDIT, $viewOnSite);
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addTab('Le spectacle');
        yield TextField::new('title', 'Titre');
        yield TextField::new('subtitle', 'Sous-titre')
            ->setHelp('Facultatif. Sous le titre sur la page du spectacle, affiché en minuscules.')
            ->hideOnIndex();
        yield SlugField::new('slug', 'Adresse')
            ->setTargetFieldName('title')
            ->setHelp('Fin de l’adresse de la page : /spectacles/…')
            ->hideOnIndex();
        yield ImageField::new('image', 'Photo principale')
            ->setBasePath(self::UPLOAD_PATH)
            ->setUploadDir('public/'.self::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].webp')
            ->setFormTypeOption('upload_new', $this->webpConverter)
            ->mimeTypes('image/jpeg,image/png,image/gif,image/webp', 'JPEG, PNG, GIF ou WebP uniquement.')
            ->setHelp('En haut de la page et dans la liste des spectacles.');
        yield TextField::new('imageAlt', 'Description de la photo')
            ->setHelp('Ce que montre la photo, pour les malvoyants et Google (texte alternatif). Ex. : Moroze, en combinaison orange, traverse la scène avec une valise. Vide : « Photo du spectacle » et le titre.')
            ->hideOnIndex();
        yield AssociationField::new('member', 'Porté par')
            ->setQueryBuilder(static fn ($queryBuilder) => $queryBuilder->andWhere('entity.member = true'))
            ->setHelp('Membre de la compagnie (voir « Membres et comptes »).');
        yield BooleanField::new('published', 'Publié')->renderAsSwitch();
        yield IntegerField::new('position', 'Ordre')->setHelp('Ordre dans la liste, du plus petit au plus grand.');

        yield FormField::addFieldset('Pastilles')->hideOnIndex();
        yield TextField::new('genre', 'Genre')->setHelp('Ex. : Clown')->hideOnIndex();
        yield IntegerField::new('creationYear', 'Année de création')->hideOnIndex();
        yield IntegerField::new('minimumAge', 'À partir de (âge)')->hideOnIndex();
        yield TextField::new('venues', 'Lieux')->setHelp('Ex. : EXT / INT')->hideOnIndex();
        yield IntegerField::new('durationMinutes', 'Durée (minutes)')->hideOnIndex();

        yield FormField::addTab('Textes et teaser');
        yield TextEditorField::new('catchphrase', 'Phrase d’accroche')
            ->setNumOfRows(3)
            ->hideOnIndex();
        yield TextEditorField::new('synopsis', 'Synopsis')
            ->setNumOfRows(10)
            ->setHelp('Gras, italique, listes et liens sont repris sur le site. Laisser une ligne vide entre deux paragraphes.')
            ->hideOnIndex();
        yield FormField::addFieldset('Teaser')
            ->setHelp('Au choix : un lien YouTube / Vimeo, ou un fichier vidéo. Si les deux sont remplis, le fichier est affiché.')
            ->hideOnIndex();
        yield UrlField::new('teaserUrl', 'Lien')
            ->setHelp('Lien YouTube ou Vimeo : le lien « Partager » ou l’adresse de la page de la vidéo suffit.')
            ->hideOnIndex();
        yield FileField::new('teaserFile', 'Fichier vidéo')
            ->setBasePath(self::UPLOAD_PATH)
            ->setUploadDir('public/'.self::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')
            ->mimeTypes('video/mp4,video/webm', 'MP4 ou WebM uniquement.')
            ->maxSize('400M')
            ->setHelp('MP4 (H.264) ou WebM, 400 Mo maximum. Une vidéo courte et compressée se charge plus vite chez les visiteurs.')
            ->hideOnIndex();

        yield FormField::addTab('Distribution');
        yield CollectionField::new('credits', 'Distribution')
            ->useEntryCrudForm(ShowCreditCrudController::class)
            ->allowAdd()
            ->allowDelete()
            ->setHelp('Ex. : « De et avec » → Teddy Moulin.')
            ->hideOnIndex();

        yield FormField::addTab('Dates');
        yield CollectionField::new('performances', 'Dates')
            ->useEntryCrudForm(PerformanceCrudController::class)
            ->allowAdd()
            ->allowDelete()
            ->setHelp('Les dates passées s’affichent sur la page du spectacle (« Quelques dates jouées »), les dates à venir dans l’Agenda.')
            ->hideOnIndex();

        yield FormField::addTab('Photos');
        yield ImageField::new('galleryPhotos', 'Photos du spectacle')
            // Optional: EasyAdmin makes the field required because the column is NOT NULL (empty list).
            ->setRequired(false)
            ->setBasePath(self::UPLOAD_PATH)
            ->setUploadDir('public/'.self::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].webp')
            ->setFormTypeOption('multiple', true)
            ->setFormTypeOption('upload_new', $this->webpConverter)
            ->mimeTypes('image/jpeg,image/png,image/gif,image/webp', 'JPEG, PNG, GIF ou WebP uniquement.')
            ->maxSize('30M')
            ->setHelp('Le carrousel de la page du spectacle, dans l’ordre d’envoi. Plusieurs photos possibles (Ctrl ou Maj pour en choisir plusieurs).')
            ->hideOnIndex();

        yield FormField::addTab('Partenaires');
        yield CollectionField::new('partners', 'Partenaires')
            ->useEntryCrudForm(ShowPartnerCrudController::class)
            ->allowAdd()
            ->allowDelete()
            ->setHelp('Leurs logos, en bas de la page du spectacle. Aucun partenaire : rien n’est affiché.')
            ->hideOnIndex();

        yield FormField::addTab('Espace pro');
        foreach ([
            'pressKit' => 'Dossier de diffusion',
            'technicalRider' => 'Fiche technique',
            'standsTechnicalRider' => 'Fiche technique gradins',
        ] as $property => $label) {
            yield FileField::new($property, $label)
                ->setBasePath(self::UPLOAD_PATH)
                ->setUploadDir('public/'.self::UPLOAD_PATH)
                ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')
                ->mimeTypes('application/pdf,application/zip', 'PDF ou ZIP uniquement.')
                ->maxSize('50M')
                ->hideOnIndex();
        }

        // Original files, not converted to WebP: they are downloaded for print.
        yield ImageField::new('pressPhotos', 'Photos communication')
            // Optional: EasyAdmin makes the field required because the column is NOT NULL (empty list).
            ->setRequired(false)
            ->setBasePath(self::UPLOAD_PATH)
            ->setUploadDir('public/'.self::UPLOAD_PATH)
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')
            ->setFormTypeOption('multiple', true)
            ->mimeTypes('image/jpeg,image/png,image/webp', 'JPEG, PNG ou WebP uniquement.')
            ->maxSize('30M')
            ->setHelp('Plusieurs photos possibles (Ctrl ou Maj pour en choisir plusieurs). Gardées telles quelles, en pleine qualité, pour l’impression.')
            ->hideOnIndex();
    }
}
