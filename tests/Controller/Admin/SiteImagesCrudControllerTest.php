<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use App\Repository\SiteImagesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SiteImagesCrudControllerTest extends WebTestCase
{
    public function testWithoutUploadTheOriginalImagesAreShown(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertStringContainsString('/assets/images/logo-fdp-', (string) $crawler->filter('.home-logo img')->attr('src'));
        self::assertStringContainsString('/assets/images/teddy-', (string) $crawler->filter('.home-figure--left')->attr('src'));
        self::assertSelectorExists('.home-figure--left[alt="Teddy Moulin"][width="1024"][height="1536"]');
        self::assertSelectorExists('.home-figure--right[alt="Angéline Delourme"]');

        $crawler = $client->request('GET', '/spectacles');
        self::assertStringContainsString('/assets/images/logo-fdp-small-', (string) $crawler->filter('.site-logo img')->attr('src'));
    }

    public function testAdminUploadsTheLogoAndTheHomePagePeople(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createAdmin());
        $client->followRedirects();

        $dir = sys_get_temp_dir().'/site-images-'.bin2hex(random_bytes(4));
        mkdir($dir);
        imagepng(imagecreatetruecolor(300, 300), $dir.'/logo.png');
        imagepng(imagecreatetruecolor(200, 300), $dir.'/gauche.png');
        imagepng(imagecreatetruecolor(200, 300), $dir.'/droite.png');

        $crawler = $client->request('GET', '/admin');
        $crawler = $client->click($crawler->selectLink('Accueil et images')->link());
        $form = $crawler->selectButton('Sauvegarder et modifier')->form([
            'SiteImages[homeLeftImageAlt]' => 'Teddy en clown',
            'SiteImages[homeRightImageAlt]' => 'Angéline en clown',
            'SiteImages[homeIntro]' => '<div>Une compagnie de <strong>clown</strong>.</div>',
        ]);
        $form['SiteImages[logo][file]']->upload($dir.'/logo.png');
        $form['SiteImages[homeLeftImage][file]']->upload($dir.'/gauche.png');
        $form['SiteImages[homeRightImage][file]']->upload($dir.'/droite.png');
        $client->submit($form);
        self::assertResponseIsSuccessful();

        $images = static::getContainer()->get(SiteImagesRepository::class)->get();
        $uploadDir = static::getContainer()->getParameter('kernel.project_dir').'/public/uploads/site/';
        $stored = [$images->getLogo(), $images->getHomeLeftImage(), $images->getHomeRightImage()];

        try {
            foreach ($stored as $file) {
                self::assertSame(IMAGETYPE_WEBP, exif_imagetype($uploadDir.$file));
            }

            $client->request('GET', '/');
            self::assertSelectorExists(\sprintf('.home-logo img[src="/uploads/site/%s"][width="300"][height="300"]', $images->getLogo()));
            self::assertSelectorExists(\sprintf('.home-figure--left[src="/uploads/site/%s"][alt="Teddy en clown"]', $images->getHomeLeftImage()));
            self::assertSelectorExists(\sprintf('.home-figure--right[src="/uploads/site/%s"][alt="Angéline en clown"]', $images->getHomeRightImage()));
            self::assertSelectorTextSame('.home-intro', 'Une compagnie de clown.');
            self::assertSelectorTextSame('.home-intro strong', 'clown');

            $client->request('GET', '/compagnie');
            self::assertSelectorExists(\sprintf('.site-logo img[src="/uploads/site/%s"]', $images->getLogo()));
        } finally {
            foreach (array_filter($stored) as $file) {
                @unlink($uploadDir.$file);
            }
            array_map('unlink', glob($dir.'/*'));
            rmdir($dir);
        }
    }

    private function createAdmin(): User
    {
        $user = (new User())->setUsername('admin-site-images')->setRoles(['ROLE_ADMIN']);
        $user->setPassword('not-used');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
