<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\WorkshopRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The Ateliers page (sketch 8). Only one row.
 */
#[ORM\Entity(repositoryClass: WorkshopRepository::class)]
class Workshop
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private ?string $title = 'Les ateliers';

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $subtitle = null;

    /** Paragraphs separated by a blank line. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $text = null;

    /** @var Collection<int, WorkshopGalleryItem> */
    #[ORM\OneToMany(targetEntity: WorkshopGalleryItem::class, mappedBy: 'workshop', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    #[Assert\Valid]
    private Collection $gallery;

    public function __construct()
    {
        $this->gallery = new ArrayCollection();
    }

    public function __toString(): string
    {
        return 'Les ateliers';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getSubtitle(): ?string
    {
        return $this->subtitle;
    }

    public function setSubtitle(?string $subtitle): static
    {
        $this->subtitle = $subtitle;

        return $this;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(?string $text): static
    {
        $this->text = $text;

        return $this;
    }


    /**
     * @return Collection<int, WorkshopGalleryItem>
     */
    public function getGallery(): Collection
    {
        return $this->gallery;
    }

    public function addGallery(WorkshopGalleryItem $item): static
    {
        if (!$this->gallery->contains($item)) {
            $this->gallery->add($item);
            $item->setWorkshop($this);
        }

        return $this;
    }

    public function removeGallery(WorkshopGalleryItem $item): static
    {
        if ($this->gallery->removeElement($item) && $item->getWorkshop() === $this) {
            $item->setWorkshop(null);
        }

        return $this;
    }
}
