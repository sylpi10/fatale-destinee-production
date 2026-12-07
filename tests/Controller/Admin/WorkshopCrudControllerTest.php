<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use App\Repository\WorkshopRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class WorkshopCrudControllerTest extends WebTestCase
{
    public function testAdminEditsTheWorkshopsPage(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createAdmin());
        $client->followRedirects();

        $png = sys_get_temp_dir().'/atelier-'.bin2hex(random_bytes(4)).'.png';
        imagepng(imagecreatetruecolor(1200, 800), $png);

        $crawler = $client->request('GET', '/admin');
        $crawler = $client->click($crawler->selectLink('Ateliers')->link());
        self::assertSelectorExists('a:contains("Voir sur le site")');
        $form = $crawler->selectButton('Sauvegarder et modifier')->form([
            'Workshop[title]' => 'Les stages',
            'Workshop[subtitle]' => 'clown et improvisation',
            'Workshop[text]' => "Premier paragraphe.\n\nSecond paragraphe.",
            'Workshop[imageAlt]' => 'Des stagiaires en cercle',
        ]);
        $form['Workshop[image][file]']->upload($png);
        $client->submit($form);
        self::assertResponseIsSuccessful();

        $image = (string) static::getContainer()->get(WorkshopRepository::class)->get()->getImage();
        $stored = static::getContainer()->getParameter('kernel.project_dir').'/public/uploads/ateliers/'.$image;

        try {
            self::assertStringEndsWith('.webp', $image);
            self::assertSame(IMAGETYPE_WEBP, exif_imagetype($stored));

            $crawler = $client->request('GET', '/ateliers');
            self::assertSelectorTextSame('h1', 'Les stages');
            self::assertSelectorTextSame('.page-title p', 'clown et improvisation');
            self::assertSame(['Premier paragraphe.', 'Second paragraphe.', 'S\'inscrire'], $crawler->filter('main .section p')->each(static fn ($p) => $p->text()));
            self::assertSelectorExists('main a[href="/contact"]');
            self::assertCount(1, $crawler->filter('img.workshop-photo[alt="Des stagiaires en cercle"][width="1200"][height="800"]'));
            self::assertSelectorTextContains('title', 'Les stages');
        } finally {
            @unlink($stored);
            @unlink($png);
        }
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
