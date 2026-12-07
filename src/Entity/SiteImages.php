<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SiteImagesRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Images shared by the whole site: the logo and the two people of the home page.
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
}
