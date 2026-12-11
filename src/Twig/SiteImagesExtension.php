<?php

declare(strict_types=1);

namespace App\Twig;

use App\Controller\Admin\SiteImagesCrudController;
use App\Entity\SiteImages;
use App\Repository\SiteImagesRepository;
use Symfony\Component\Asset\Packages;
use Twig\Attribute\AsTwigFunction;

/**
 * The logo and the home page people uploaded in the admin ("Accueil et images"),
 * or the images of assets/images while none is uploaded.
 */
final class SiteImagesExtension
{
    /** Image of assets/images used while none is uploaded: path, width, height. */
    private const array FALLBACKS = [
        'logo' => ['images/logo-fdp.webp', 1024, 1024],
        'logo_small' => ['images/logo-fdp-small.webp', 256, 256],
        'home_left' => ['images/teddy.webp', 1024, 1536],
        'home_right' => ['images/angeline.webp', 1024, 1536],
    ];

    private ?SiteImages $siteImages = null;

    public function __construct(
        private readonly SiteImagesRepository $repository,
        private readonly ImageExtension $imageExtension,
        private readonly Packages $packages,
    ) {
    }

    #[AsTwigFunction('site_images')]
    public function siteImages(): SiteImages
    {
        return $this->siteImages ??= $this->repository->get();
    }

    /**
     * src (and srcset, sizes, width, height) of a site image.
     *
     * @param 'logo'|'logo_small'|'home_left'|'home_right' $name
     */
    #[AsTwigFunction('site_image_attrs', isSafe: ['html'])]
    public function siteImageAttrs(string $name, string $sizes): string
    {
        $images = $this->siteImages();
        $file = match ($name) {
            'logo', 'logo_small' => $images->getLogo(),
            'home_left' => $images->getHomeLeftImage(),
            'home_right' => $images->getHomeRightImage(),
        };

        if (null !== $file && '' !== $file) {
            return $this->imageExtension->imageAttrs(SiteImagesCrudController::UPLOAD_PATH.'/'.$file, $sizes);
        }

        [$path, $width, $height] = self::FALLBACKS[$name];

        return \sprintf('src="%s" width="%d" height="%d"', htmlspecialchars($this->packages->getUrl($path)), $width, $height);
    }

    /** Absolute-path URL of the logo, for structured data. */
    #[AsTwigFunction('site_logo_url')]
    public function logoUrl(): string
    {
        $logo = $this->siteImages()->getLogo();

        return $this->packages->getUrl(null !== $logo && '' !== $logo
            ? SiteImagesCrudController::UPLOAD_PATH.'/'.$logo
            : self::FALLBACKS['logo'][0]);
    }
}
