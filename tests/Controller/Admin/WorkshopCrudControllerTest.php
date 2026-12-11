<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use App\Repository\WorkshopRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class WorkshopCrudControllerTest extends WebTestCase
{
    public function testAdminEditsTheWorkshopsPageAndItsGalleries(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createAdmin());
        $client->followRedirects();

        $dir = sys_get_temp_dir().'/atelier-'.bin2hex(random_bytes(4));
        mkdir($dir);
        imagepng(imagecreatetruecolor(1200, 800), $dir.'/masques-1.png');
        imagejpeg(imagecreatetruecolor(800, 600), $dir.'/masques-2.jpg');
        imagejpeg(imagecreatetruecolor(800, 600), $dir.'/scene.jpg');

        $crawler = $client->request('GET', '/admin');
        $crawler = $client->click($crawler->selectLink('Ateliers')->link());
        self::assertSelectorExists('a:contains("Voir sur le site")');
        // The image picker of the galleries works: its scripts are on the page,
        // though no ImageField is at the top level of the form.
        self::assertSelectorExists('script[src*="field-file-upload"]');
        self::assertSelectorExists('script[src*="field-image"]');
        $form = $crawler->selectButton('Sauvegarder et modifier')->form([
            'Workshop[title]' => 'Les stages',
            'Workshop[subtitle]' => 'clown et improvisation',
            'Workshop[text]' => "Premier paragraphe.\n\nSecond paragraphe.",
        ]);
        // What the "Ajouter" button of the collection adds in the browser, several images at once in each.
        $values = $form->getPhpValues();
        $values['Workshop']['galleries'] = [
            ['title' => 'Les masques', 'author' => 'Groupe du mardi', 'place' => 'Salle des Arceaux', 'date' => '2026-06-20', 'position' => '2'],
            ['title' => 'La scène', 'author' => '', 'place' => '', 'date' => '', 'position' => '1'],
        ];
        $upload = static fn (string $name, string $type): array => ['name' => $name, 'type' => $type, 'tmp_name' => $dir.'/'.$name, 'error' => \UPLOAD_ERR_OK, 'size' => filesize($dir.'/'.$name)];
        $files = $form->getPhpFiles();
        $files['Workshop']['galleries'] = [
            ['images' => ['file' => [$upload('masques-1.png', 'image/png'), $upload('masques-2.jpg', 'image/jpeg')]]],
            ['images' => ['file' => [$upload('scene.jpg', 'image/jpeg')]]],
        ];
        $client->request('POST', $form->getUri(), $values, $files);
        self::assertResponseIsSuccessful();

        $workshop = static::getContainer()->get(WorkshopRepository::class)->get();
        static::getContainer()->get(EntityManagerInterface::class)->refresh($workshop);
        $uploadDir = static::getContainer()->getParameter('kernel.project_dir').'/public/uploads/ateliers/';
        $images = array_merge(...$workshop->getGalleries()->map(static fn ($gallery): array => $gallery->getImages())->getValues());

        try {
            // Ordered by position: "La scène" first.
            self::assertSame([1, 2], $workshop->getGalleries()->map(static fn ($gallery): int => \count($gallery->getImages()))->getValues());
            foreach ($images as $image) {
                self::assertStringEndsWith('.webp', $image);
                self::assertSame(IMAGETYPE_WEBP, exif_imagetype($uploadDir.$image));
            }

            $crawler = $client->request('GET', '/ateliers');
            self::assertSelectorTextSame('h1', 'Les stages');
            self::assertSelectorTextSame('.page-title p', 'clown et improvisation');
            self::assertSame(['Premier paragraphe.', 'Second paragraphe.', 'S\'inscrire'], $crawler->filter('main .section')->first()->filter('p')->each(static fn ($p) => $p->text()));
            self::assertSelectorExists('main a[href="/contact"]');
            self::assertSelectorTextContains('title', 'Les stages');
            // In the order chosen in the admin, each one a carousel like on a show page.
            self::assertSame(
                ['La scène', 'Les masques'],
                $crawler->filter('.workshop-gallery h2')->each(static fn ($title): string => $title->text()),
            );
            // The date is optional; when given, after the author and the place.
            self::assertSame(['Groupe du mardi · Salle des Arceaux · 20 juin 2026'], $crawler->filter('.workshop-gallery__meta')->each(static fn ($meta): string => $meta->text()));
            $masques = $crawler->filter('.workshop-gallery')->eq(1);
            self::assertCount(2, $masques->filter('.carousel[data-controller="carousel"] .carousel-track img'));
            self::assertCount(1, $masques->filter('.carousel-fullscreen'));
            self::assertCount(2, $masques->filter('.carousel-button'));
            self::assertSame('Les masques – photo 1 sur 2', $masques->filter('img')->first()->attr('alt'));
            // A single photo: no arrows, but still full screen.
            $scene = $crawler->filter('.workshop-gallery')->eq(0);
            self::assertCount(0, $scene->filter('.carousel-button'));
            self::assertCount(1, $scene->filter('.carousel-fullscreen'));
        } finally {
            foreach ($images as $image) {
                @unlink($uploadDir.$image);
            }
            array_map('unlink', glob($dir.'/*'));
            rmdir($dir);
        }
    }

    public function testAGalleryNeedsAtLeastOneImage(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createAdmin());
        $client->followRedirects();

        $crawler = $client->request('GET', '/admin');
        $crawler = $client->click($crawler->selectLink('Ateliers')->link());
        $form = $crawler->selectButton('Sauvegarder et modifier')->form();
        $values = $form->getPhpValues();
        $values['Workshop']['galleries'] = [['title' => 'Vide', 'author' => '', 'place' => '', 'position' => '1']];
        $client->request('POST', $form->getUri(), $values);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Choisissez au moins une image.');
        // The form changed the managed entity, but nothing was saved.
        $workshop = static::getContainer()->get(WorkshopRepository::class)->get();
        static::getContainer()->get(EntityManagerInterface::class)->refresh($workshop);
        self::assertCount(0, $workshop->getGalleries());
    }

    public function testThePageHasNoGalleryUntilOneIsAdded(): void
    {
        $client = static::createClient();
        $client->request('GET', '/ateliers');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.workshop-gallery');
        self::assertSelectorNotExists('.carousel');
        self::assertSelectorNotExists('main img');
    }

    public function testTheTitleIsRequired(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createAdmin());
        $client->followRedirects();

        $crawler = $client->request('GET', '/admin');
        $client->click($crawler->selectLink('Ateliers')->link());
        $client->submitForm('Sauvegarder et modifier', ['Workshop[title]' => '']);

        self::assertResponseStatusCodeSame(422);
        // The form changed the managed entity, but nothing was saved.
        $workshop = static::getContainer()->get(WorkshopRepository::class)->get();
        static::getContainer()->get(EntityManagerInterface::class)->refresh($workshop);
        self::assertSame('Les ateliers', $workshop->getTitle());
    }

    private function createAdmin(): User
    {
        $user = (new User())->setUsername('admin-workshop')->setRoles(['ROLE_ADMIN']);
        $user->setPassword('not-used');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
