<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SiteImagesRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Images shared by the whole site (the logo and the two people of the home page),
 * the sounds of the logo and the presentation text of the home page.
 * Only one row. An empty image keeps the one of assets/images.
 */
#[ORM\Entity(repositoryClass: SiteImagesRepository::class)]
class SiteImages
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** File name in public/uploads/site. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logo = null;

    /** Person on the left of the home page. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $homeLeftImage = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $homeLeftImageAlt = 'Teddy Moulin';

    /** Person on the right of the home page. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $homeRightImage = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $homeRightImageAlt = 'Angéline Delourme';

    /** Sounds played at random when the logo of the home page is clicked; file names in public/uploads/site. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoSound1 = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $logoSound2 = null;

    /** Under the logo and the menu of the home page; HTML from the admin's rich editor. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $homeIntro = self::DEFAULT_HOME_INTRO;

    public const string DEFAULT_HOME_INTRO = '<div>Fatale Destinée Production est une compagnie de clown et de théâtre créée en 2025 à Montpellier par Angéline Delourme et Teddy Moulin. Elle crée des spectacles où l’absurde, l’humour décalé et la poésie interrogent notre place dans le monde.</div>'
        .'<div><br></div>'
        .'<div>Ses spectacles se jouent en salle et en rue : théâtres, festivals, saisons culturelles, médiathèques et communes de l’Hérault et d’Occitanie, et au-delà.</div>';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLogo(): ?string
    {
        return $this->logo;
    }

    public function setLogo(?string $logo): static
    {
        $this->logo = $logo;

        return $this;
    }

    public function getHomeLeftImage(): ?string
    {
        return $this->homeLeftImage;
    }

    public function setHomeLeftImage(?string $homeLeftImage): static
    {
        $this->homeLeftImage = $homeLeftImage;

        return $this;
    }

    public function getHomeLeftImageAlt(): ?string
    {
        return $this->homeLeftImageAlt;
    }

    public function setHomeLeftImageAlt(?string $homeLeftImageAlt): static
    {
        $this->homeLeftImageAlt = $homeLeftImageAlt;

        return $this;
    }

    public function getHomeRightImage(): ?string
    {
        return $this->homeRightImage;
    }

    public function setHomeRightImage(?string $homeRightImage): static
    {
        $this->homeRightImage = $homeRightImage;

        return $this;
    }

    public function getHomeRightImageAlt(): ?string
    {
        return $this->homeRightImageAlt;
    }

    public function setHomeRightImageAlt(?string $homeRightImageAlt): static
    {
        $this->homeRightImageAlt = $homeRightImageAlt;

        return $this;
    }

    public function getHomeIntro(): ?string
    {
        return $this->homeIntro;
    }

    public function setHomeIntro(?string $homeIntro): static
    {
        $this->homeIntro = $homeIntro;

        return $this;
    }

    public function getLogoSound1(): ?string
    {
        return $this->logoSound1;
    }

    public function setLogoSound1(?string $logoSound1): static
    {
        $this->logoSound1 = $logoSound1;

        return $this;
    }

    public function getLogoSound2(): ?string
    {
        return $this->logoSound2;
    }

    public function setLogoSound2(?string $logoSound2): static
    {
        $this->logoSound2 = $logoSound2;

        return $this;
    }

    /**
     * The sounds uploaded, without the empty ones.
     *
     * @return list<string>
     */
    public function getLogoSounds(): array
    {
        return array_values(array_filter([$this->logoSound1, $this->logoSound2]));
    }
}
