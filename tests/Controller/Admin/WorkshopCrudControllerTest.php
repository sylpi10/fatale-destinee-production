<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use App\Repository\WorkshopRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class WorkshopCrudControllerTest extends WebTestCase
{
    public function testAdminEditsTheWorkshopsPageAndItsGallery(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createAdmin());
        $client->followRedirects();

        $dir = sys_get_temp_dir().'/atelier-'.bin2hex(random_bytes(4));
        mkdir($dir);
        imagepng(imagecreatetruecolor(1200, 800), $dir.'/masques.png');
        imagejpeg(imagecreatetruecolor(800, 600), $dir.'/scene.jpg');

        $crawler = $client->request('GET', '/admin');
        $crawler = $client->click($crawler->selectLink('Ateliers')->link());
        self::assertSelectorExists('a:contains("Voir sur le site")');
        // The photo of the page is gone, replaced by the gallery.
        self::assertSelectorNotExists('input[name^="Workshop[image]"]');
        $form = $crawler->selectButton('Sauvegarder et modifier')->form([
            'Workshop[title]' => 'Les stages',
            'Workshop[subtitle]' => 'clown et improvisation',
            'Workshop[text]' => "Premier paragraphe.\n\nSecond paragraphe.",
        ]);
        // What the "Ajouter" button of the collection adds in the browser.
        $values = $form->getPhpValues();
        $values['Workshop']['gallery'] = [
            ['title' => 'Les masques', 'author' => 'Groupe du mardi', 'place' => 'Salle des Arceaux', 'position' => '2'],
            ['title' => 'La scène', 'author' => '', 'place' => '', 'position' => '1'],
        ];
        $files = $form->getPhpFiles();
        foreach (['masques.png' => 'image/png', 'scene.jpg' => 'image/jpeg'] as $name => $type) {
            $files['Workshop']['gallery'][] = ['image' => ['file' => ['name' => $name, 'type' => $type, 'tmp_name' => $dir.'/'.$name, 'error' => \UPLOAD_ERR_OK, 'size' => filesize($dir.'/'.$name)]]];
        }
        $client->request('POST', $form->getUri(), $values, $files);
        self::assertResponseIsSuccessful();

        $workshop = static::getContainer()->get(WorkshopRepository::class)->get();
        static::getContainer()->get(EntityManagerInterface::class)->refresh($workshop);
        $uploadDir = static::getContainer()->getParameter('kernel.project_dir').'/public/uploads/ateliers/';
        $images = $workshop->getGallery()->map(static fn ($item): string => (string) $item->getImage())->toArray();

        try {
            self::assertCount(2, $images);
            foreach ($images as $image) {
                self::assertStringEndsWith('.webp', $image);
                self::assertSame(IMAGETYPE_WEBP, exif_imagetype($uploadDir.$image));
            }

            $crawler = $client->request('GET', '/ateliers');
            self::assertSelectorTextSame('h1', 'Les stages');
            self::assertSelectorTextSame('.page-title p', 'clown et improvisation');
            self::assertSame(['Premier paragraphe.', 'Second paragraphe.', 'S\'inscrire'], $crawler->filter('main .section p')->each(static fn ($p) => $p->text()));
            self::assertSelectorExists('main a[href="/contact"]');
            self::assertSelectorTextContains('title', 'Les stages');
            // In the order chosen in the admin, the author and place under the title.
            self::assertSame(
                ['La scène', 'Les masques'],
                $crawler->filter('.workshop-gallery__title')->each(static fn ($title): string => $title->text()),
            );
            self::assertSame(['Groupe du mardi · Salle des Arceaux'], $crawler->filter('.workshop-gallery__meta')->each(static fn ($meta): string => $meta->text()));
            self::assertSelectorExists('.workshop-gallery img[alt="Les masques, Groupe du mardi"][width="1200"][height="800"]');
        } finally {
            foreach ($images as $image) {
                @unlink($uploadDir.$image);
            }
            array_map('unlink', glob($dir.'/*'));
            rmdir($dir);
        }
    }

    public function testThePageHasNoGalleryUntilOneIsAdded(): void
    {
        $client = static::createClient();
        $client->request('GET', '/ateliers');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.workshop-gallery');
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
