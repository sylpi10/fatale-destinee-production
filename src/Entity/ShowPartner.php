<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ShowPartnerRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A partner of a show: its logo at the bottom of the show page.
 */
#[ORM\Entity(repositoryClass: ShowPartnerRepository::class)]
class ShowPartner
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'partners')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Show $show = null;

    /** Name of the partner, the alternative text of its logo: "Région Occitanie". */
    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private ?string $name = null;

    /** Converted to WebP, file name in public/uploads/spectacles. */
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Choisissez le logo du partenaire.')]
    private ?string $logo = null;

    /** Optional backdrop behind the logo, for white or grey logos on a transparent background: "#141414". */
    #[ORM\Column(length: 7, nullable: true)]
    #[Assert\CssColor(formats: Assert\CssColor::HEX_LONG, message: 'Couleur au format #RRGGBB, par exemple #141414.')]
    private ?string $logoBackground = null;

    #[ORM\Column]
    private int $position = 0;

    public function __toString(): string
    {
        return (string) $this->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getShow(): ?Show
    {
        return $this->show;
    }

    public function setShow(?Show $show): static
    {
        $this->show = $show;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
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

    public function getLogoBackground(): ?string
    {
        return $this->logoBackground;
    }

    public function setLogoBackground(?string $logoBackground): static
    {
        $logoBackground = trim((string) $logoBackground);
        $this->logoBackground = '' === $logoBackground ? null : strtolower($logoBackground);

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }
}
