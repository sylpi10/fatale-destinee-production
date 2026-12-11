<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use App\Entity\Performance;
use App\Entity\Show;
use App\Entity\ShowPartner;
use App\Entity\ShowCredit;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class ShowControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $teddy = (new User())->setUsername('teddy')->setFirstName('Teddy')->setLastName('Moulin')->setMember(true);

        $this->persist(
            $teddy,
            (new Show())
                ->setTitle('Qu\'est-ce que je fous là ?')
                ->setSlug('qu-est-ce-que-je-fous-la')
                ->setPublished(true)
                ->setPosition(1)
                ->setMember($teddy)
                ->setGenre('Clown')
                ->setCreationYear(2026)
                ->setMinimumAge(8)
                ->setVenues('EXT / INT')
                ->setDurationMinutes(55)
                ->setCatchphrase('<div>Moroze cherche <em>sa</em> place.</div>')
                ->setSynopsis('<div>Premier <strong>paragraphe</strong>.<script>alert(1)</script></div><div><br></div><div onclick="alert(1)">Second <a href="javascript:alert(1)">paragraphe</a>.</div>')
                ->addCredit((new ShowCredit())->setRole('De et avec')->setPeople('Teddy Moulin')),
            (new Show())->setTitle('Brouillon')->setSlug('brouillon')->setPosition(0),
        );
    }

    public function testListShowsOnlyPublishedShows(): void
    {
        $this->client->request('GET', '/spectacles');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.show-card');
        self::assertSelectorTextSame('.show-card h2', 'Qu\'est-ce que je fous là ?');
        self::assertSelectorTextSame('.show-card p', 'Teddy Moulin · Clown · Création 2026');
    }

    public function testShowPageDisplaysTheShowFromTheDatabase(): void
    {
        $this->client->request('GET', '/spectacles');
        $this->client->clickLink('Qu\'est-ce que je fous là ?');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Qu\'est-ce que je fous là ?');
        self::assertSelectorNotExists('.show-subtitle');
        self::assertSelectorTextSame('.show-genre', 'Clown');
        self::assertSame(
            ['Création 2026', 'À partir de 8 ans', 'EXT / INT', '55 min'],
            $this->client->getCrawler()->filter('.show-facts li')->each(static fn ($li): string => $li->text()),
        );
        self::assertSelectorTextSame('.catchphrase', 'Moroze cherche sa place.');
        self::assertSelectorTextSame('.catchphrase em', 'sa');
        // Formatting from the admin's rich editor is kept, anything risky is stripped.
        self::assertSelectorTextSame('.synopsis strong', 'paragraphe');
        self::assertSelectorNotExists('.synopsis script');
        self::assertSelectorNotExists('.synopsis [onclick]');
        self::assertSelectorNotExists('.synopsis a[href^="javascript"]');
        self::assertSelectorTextContains('.synopsis', 'Second paragraphe.');
        self::assertSelectorTextSame('.credits dd', 'Teddy Moulin');
        // No document, date or photo: no "Espace pro", "Quelques dates jouées" or carousel.
        self::assertSelectorNotExists('.pro-links');
        self::assertSelectorNotExists('.played-dates');
        self::assertSelectorNotExists('.carousel');
        self::assertSelectorTextSame('#site-menu a[aria-current="page"]', 'Spectacles');
    }

    public function testAnUploadedTeaserWinsOverTheLinkAndPressPhotosAreDownloadable(): void
    {
        $this->persist((new Show())
            ->setTitle('Girouette')
            ->setSlug('girouette')
            ->setPublished(true)
            ->setTeaserUrl('https://player.vimeo.com/video/1')
            ->setTeaserFile('girouette-teaser.mp4')
            ->setPressPhotos(['girouette-1.jpg', 'girouette-2.jpg']));

        $this->client->request('GET', '/spectacles/girouette');

        self::assertSelectorExists('.teaser video[src="/uploads/spectacles/girouette-teaser.mp4"]');
        self::assertSelectorNotExists('.teaser iframe');
        // One link to the page of the photos, not one link per photo.
        self::assertSame(
            [['Photos communication', '/spectacles/girouette/photos-communication']],
            $this->client->getCrawler()->filter('.pro-links a')->each(static fn ($a): array => [$a->text(), $a->attr('href')]),
        );
    }

    public function testThePressPhotosPageOffersEachOriginalToDownload(): void
    {
        $this->persist((new Show())
            ->setTitle('Girouette')
            ->setSlug('girouette')
            ->setPublished(true)
            ->setPressPhotos(['girouette-credit-photo-marc-0cd73c8a5096486563ec741e0d2a9e85ad97eea7.jpg', 'girouette-2.jpg']));

        $this->client->request('GET', '/spectacles/girouette');
        $this->client->clickLink('Photos communication');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Photos communication');
        self::assertSelectorCount(2, '.press-photos img');
        // The original file, named without the upload hash so the photographer's credit stays.
        self::assertSame(
            [
                ['/uploads/spectacles/girouette-credit-photo-marc-0cd73c8a5096486563ec741e0d2a9e85ad97eea7.jpg', 'girouette-credit-photo-marc.jpg'],
                ['/uploads/spectacles/girouette-2.jpg', 'girouette-2.jpg'],
            ],
            $this->client->getCrawler()->filter('.press-photos a.download-button')->each(static fn ($a): array => [$a->attr('href'), $a->attr('download')]),
        );
        self::assertSelectorTextContains('.press-photos li:first-child .sr-only', 'Télécharger la photo 1');
        self::assertSelectorExists('.pro-back a[href="/spectacles/girouette"]');
    }

    public function testThePressPhotosPageIsNotFoundWithoutPhotos(): void
    {
        $this->client->request('GET', '/spectacles/qu-est-ce-que-je-fous-la/photos-communication');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAPdfDocumentOpensInAReadingPageWithADownloadButton(): void
    {
        $this->persist((new Show())
            ->setTitle('Girouette')
            ->setSlug('girouette')
            ->setPublished(true)
            ->setPressKit('dossier-girouette-730b332deb4cee0760581dee8102196d510a4ef7.pdf')
            ->setTechnicalRider('fiche-girouette.zip'));

        $this->client->request('GET', '/spectacles/girouette');
        self::assertSame(
            [['Dossier de diffusion', '/spectacles/girouette/dossier-de-diffusion', null], ['Fiche technique', '/uploads/spectacles/fiche-girouette.zip', 'fiche-girouette.zip']],
            $this->client->getCrawler()->filter('.pro-links a')->each(static fn ($a): array => [$a->text(), $a->attr('href'), $a->attr('download')]),
        );

        $this->client->clickLink('Dossier de diffusion');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Dossier de diffusion');
        self::assertSelectorExists('object.document-viewer[type="application/pdf"][data="/uploads/spectacles/dossier-girouette-730b332deb4cee0760581dee8102196d510a4ef7.pdf#view=FitH"]');
        self::assertSelectorExists('.document-bar a.download-button[href="/uploads/spectacles/dossier-girouette-730b332deb4cee0760581dee8102196d510a4ef7.pdf"][download="dossier-girouette.pdf"]');
        self::assertSelectorTextContains('.document-bar a.download-button', 'Télécharger');
        // A reading page: the scroll ends with the document, not on the footer.
        self::assertSelectorExists('.page--document');
        self::assertSelectorNotExists('.site-footer');

        // No file for this document, or an unknown document.
        $this->client->request('GET', '/spectacles/girouette/fiche-technique-gradins');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/spectacles/girouette/autre-chose');
        self::assertResponseStatusCodeSame(404);
    }

    public function testATeaserLinkIsEmbedded(): void
    {
        $this->persist((new Show())
            ->setTitle('Girouette')
            ->setSlug('girouette')
            ->setPublished(true)
            ->setTeaserUrl('https://player.vimeo.com/video/1'));

        $this->client->request('GET', '/spectacles/girouette');

        self::assertSelectorExists('.teaser iframe[src="https://player.vimeo.com/video/1"]');
        self::assertSelectorNotExists('.teaser video');
    }

    #[DataProvider('shareLinks')]
    public function testAShareLinkIsTurnedIntoAnEmbedLink(string $link, string $embed): void
    {
        $this->persist((new Show())
            ->setTitle('Girouette')
            ->setSlug('girouette')
            ->setPublished(true)
            ->setTeaserUrl($link));

        $this->client->request('GET', '/spectacles/girouette');

        self::assertSame($embed, $this->client->getCrawler()->filter('.teaser iframe')->attr('src'));
    }

    public static function shareLinks(): iterable
    {
        yield 'youtu.be share link' => ['https://youtu.be/sCytesSG_PM?si=LiphDIYMw963dvsb', 'https://www.youtube.com/embed/sCytesSG_PM'];
        yield 'youtu.be with start time' => ['https://youtu.be/sCytesSG_PM?si=abc&t=90', 'https://www.youtube.com/embed/sCytesSG_PM?start=90'];
        yield 'watch page' => ['https://www.youtube.com/watch?v=sCytesSG_PM&list=PL1', 'https://www.youtube.com/embed/sCytesSG_PM'];
        yield 'shorts' => ['https://youtube.com/shorts/sCytesSG_PM', 'https://www.youtube.com/embed/sCytesSG_PM'];
        yield 'embed link kept' => ['https://www.youtube.com/embed/sCytesSG_PM', 'https://www.youtube.com/embed/sCytesSG_PM'];
        yield 'vimeo page' => ['https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871'];
    }

    public function testPastDatesAreOnTheShowPageAndUpcomingOnesOnTheAgenda(): void
    {
        static::mockTime('2026-06-15 10:00');
        $show = (new Show())
            ->setTitle('Girouette')
            ->setSlug('girouette')
            ->setPublished(true)
            ->addPerformance((new Performance())->setDate(new \DateTimeImmutable('2026-03-02'))->setPlace('Perpignan'))
            ->addPerformance((new Performance())->setDate(new \DateTimeImmutable('2026-05-20'))->setPlace('Montpellier')->setEvent('Festival Saperlipopette'))
            ->addPerformance((new Performance())->setDate(new \DateTimeImmutable('2026-06-15'))->setPlace('Sète'))
            ->addPerformance((new Performance())->setDate(new \DateTimeImmutable('2026-09-01'))->setPlace('Nîmes'));
        $draft = (new Show())->setTitle('Brouillon 2')->setSlug('brouillon-2')
            ->addPerformance((new Performance())->setDate(new \DateTimeImmutable('2026-07-01'))->setPlace('Lyon'));
        $this->persist($show, $draft);

        $this->client->request('GET', '/spectacles/girouette');
        self::assertSame(
            ['2026-05-20 Montpellier Festival Saperlipopette', '2026-03-02 Perpignan'],
            $this->client->getCrawler()->filter('.played-dates li')->each(
                static fn ($li): string => $li->filter('time')->attr('datetime').' '.$li->filter('.played-dates__info')->text(),
            ),
        );
        // Shown as a calendar leaf: month, day, year.
        self::assertSelectorTextSame('.played-dates li:first-child .date-leaf', 'mai 20 2026');

        // Today's date is still to come; the draft show's date is not listed.
        $this->client->request('GET', '/agenda');
        self::assertSame(
            [['2026-06-15', 'Girouette', 'Sète'], ['2026-09-01', 'Girouette', 'Nîmes']],
            $this->client->getCrawler()->filter('.agenda-row')->each(static fn ($row): array => [
                $row->filter('time.date-leaf')->attr('datetime'),
                $row->filter('.agenda-row-show')->text(),
                $row->filter('.agenda-row-place')->text(),
            ]),
        );
        $this->client->clickLink('Girouette');
        self::assertSelectorTextSame('h1', 'Girouette');
    }

    public function testTheMainPhotoHasTheAltTextTypedInTheAdmin(): void
    {
        $this->persist(
            (new Show())->setTitle('Girouette')->setSlug('girouette')->setPublished(true)
                ->setImage('girouette.webp')->setImageAlt('Girouette, en robe noire, dans la lumière d’une poursuite'),
            (new Show())->setTitle('Moroze')->setSlug('moroze')->setPublished(true)->setImage('moroze.webp'),
        );

        $this->client->request('GET', '/spectacles/girouette');
        self::assertSelectorExists('.show-banner img[alt="Girouette, en robe noire, dans la lumière d’une poursuite"]');

        // Nothing typed: the title of the show.
        $this->client->request('GET', '/spectacles/moroze');
        self::assertSelectorExists('.show-banner img[alt="Photo du spectacle Moroze"]');
    }

    public function testThePhotosOfTheShowAreInACarousel(): void
    {
        $this->persist((new Show())
            ->setTitle('Girouette')
            ->setSlug('girouette')
            ->setPublished(true)
            ->setGalleryPhotos(['girouette-1.webp', 'girouette-2.webp']));

        $this->client->request('GET', '/spectacles/girouette');

        self::assertSame(
            ['/uploads/spectacles/girouette-1.webp', '/uploads/spectacles/girouette-2.webp'],
            $this->client->getCrawler()->filter('[data-controller="carousel"] img')->each(static fn ($img): ?string => $img->attr('src')),
        );
        self::assertSelectorExists('[data-action="carousel#next"]');
        self::assertSelectorExists('.carousel img[alt="Girouette – photo 2 sur 2"]');
        self::assertSelectorExists('[role="region"][aria-roledescription="carrousel"][aria-label="Photos du spectacle"]');
        self::assertSelectorExists('#carousel-girouette.carousel-track[tabindex="0"]');
        self::assertSelectorTextContains('[data-action="carousel#next"][aria-controls="carousel-girouette"] .sr-only', 'Photo suivante');
        self::assertSelectorExists('[data-carousel-target="status"][aria-live="polite"]');
        self::assertSelectorTextContains('[data-action="carousel#toggleFullscreen"][aria-pressed="false"] .sr-only', 'Voir en plein écran');
    }

    public function testThePartnerLogosAreShownWithTheirNameAndNothingWithoutPartners(): void
    {
        $this->persist((new Show())
            ->setTitle('Girouette')
            ->setSlug('girouette')
            ->setPublished(true)
            ->addPartner((new ShowPartner())->setName('Ville de Montpellier')->setLogo('montpellier.webp')->setLogoBackground('#141414')->setPosition(2))
            ->addPartner((new ShowPartner())->setName('Région Occitanie')->setLogo('occitanie.webp')->setPosition(1)));
        // Reloaded from the database, as on a real visit, so the order comes from the positions.
        static::getContainer()->get(EntityManagerInterface::class)->clear();

        $this->client->request('GET', '/spectacles/girouette');
        self::assertSelectorExists('.partners img[src="/uploads/spectacles/occitanie.webp"][alt="Région Occitanie"]');
        // The name comes up in a bubble on hover.
        self::assertSelectorExists('.partner[data-name="Région Occitanie"]');
        // In the order chosen in the admin; no visible caption, the name is the alt text.
        self::assertSelectorNotExists('.partners figcaption');
        self::assertSame(
            ['Région Occitanie', 'Ville de Montpellier'],
            $this->client->getCrawler()->filter('.partners img')->each(static fn ($logo): string => (string) $logo->attr('alt')),
        );
        // Only the logo given a background colour in the admin gets a backdrop.
        self::assertSelectorCount(1, '.partner--backdrop');
        self::assertSelectorExists('.partner--backdrop[style="--partner-bg: #141414"] img[alt="Ville de Montpellier"]');

        // No logo: no section, and no placeholder.
        $this->client->request('GET', '/spectacles/qu-est-ce-que-je-fous-la');
        self::assertSelectorNotExists('.partners');
        self::assertSelectorTextNotContains('main', 'Logo');
    }

    public function testTheShowDescriptionComesFromItsTexts(): void
    {
        $this->client->request('GET', '/spectacles/qu-est-ce-que-je-fous-la');
        self::assertSame(
            'Moroze cherche sa place. Premier paragraphe. Second paragraphe.',
            $this->client->getCrawler()->filter('meta[name="description"]')->attr('content'),
        );

        // Without any text yet: the title and the genre.
        $this->persist((new Show())->setTitle('Girouette')->setSlug('girouette')->setPublished(true)->setGenre('Clown'));
        $this->client->request('GET', '/spectacles/girouette');
        self::assertSame(
            'Girouette, clown, un spectacle de Fatale Destinée Production.',
            $this->client->getCrawler()->filter('meta[name="description"]')->attr('content'),
        );
    }

    public function testUnpublishedOrUnknownShowIsNotFound(): void
    {
        $this->client->request('GET', '/spectacles/brouillon');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/spectacles/nope');
        self::assertResponseStatusCodeSame(404);
    }

    private function persist(object ...$entities): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
    }
}
