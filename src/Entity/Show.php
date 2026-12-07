<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ShowRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A show of the company, as on the show page of the brief (sketches 5, 5' and 5'').
 * "show" is a reserved word in MySQL, hence the table name.
 */
#[ORM\Entity(repositoryClass: ShowRepository::class)]
#[ORM\Table(name: 'theater_show')]
#[UniqueEntity(fields: 'slug', message: 'Un autre spectacle utilise déjà cette adresse.')]
class Show
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private ?string $title = null;

    /** Under the title on the page, displayed in lowercase. */
    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $subtitle = null;

    #[ORM\Column(length: 160, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Seulement des minuscules, des chiffres et des tirets.')]
    private ?string $slug = null;

    /** Shown in the list and on the page. */
    #[ORM\Column]
    private bool $published = false;

    /** Order in the list of shows, smallest first. */
    #[ORM\Column]
    private int $position = 0;

    /** The member of the company who carries the show. */
    #[ORM\ManyToOne(inversedBy: 'shows')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $member = null;

    /** "Clown" */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $genre = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 2000, max: 2100)]
    private ?int $creationYear = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 0, max: 99)]
    private ?int $minimumAge = null;

    /** "EXT / INT" */
    #[ORM\Column(length: 40, nullable: true)]
    private ?string $venues = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    private ?int $durationMinutes = null;

    /** Hand-written catchphrase (Caveat, red). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $catchphrase = null;

    /** Paragraphs separated by a blank line. */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $synopsis = null;

    /** Embed URL of the teaser (YouTube or Vimeo "embed" link). */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(requireTld: true)]
    private ?string $teaserUrl = null;

    /** Teaser uploaded as a video file, file name in public/uploads/spectacles. Wins over $teaserUrl. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $teaserFile = null;

    /** Main photo, file name in public/uploads/spectacles. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    /** Alternative text of the image: what it shows, for screen readers and search engines. */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $imageAlt = null;

    // Documents of the "Espace pro", file names in public/uploads/spectacles.
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pressKit = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $technicalRider = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $standsTechnicalRider = null;

    /**
     * Photos for the press and programmers, file names in public/uploads/spectacles.
     * Kept in their original format: they are downloaded for print, where WebP is often not supported.
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    private array $pressPhotos = [];

    /**
     * Photos of the carousel (sketch 5''), converted to WebP, file names in public/uploads/spectacles.
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    private array $galleryPhotos = [];

    /** @var Collection<int, ShowCredit> */
    #[ORM\OneToMany(targetEntity: ShowCredit::class, mappedBy: 'show', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    #[Assert\Valid]
    private Collection $credits;

    /** @var Collection<int, Performance> */
    #[ORM\OneToMany(targetEntity: Performance::class, mappedBy: 'show', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['date' => 'DESC'])]
    #[Assert\Valid]
    private Collection $performances;

    /** @var Collection<int, ShowPartner> */
    #[ORM\OneToMany(targetEntity: ShowPartner::class, mappedBy: 'show', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC', 'id' => 'ASC'])]
    #[Assert\Valid]
    private Collection $partners;

    public function __construct()
    {
        $this->credits = new ArrayCollection();
        $this->performances = new ArrayCollection();
        $this->partners = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->title;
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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function setPublished(bool $published): static
    {
        $this->published = $published;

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

    public function getMember(): ?User
    {
        return $this->member;
    }

    public function setMember(?User $member): static
    {
        $this->member = $member;

        return $this;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(?string $genre): static
    {
        $this->genre = $genre;

        return $this;
    }

    public function getCreationYear(): ?int
    {
        return $this->creationYear;
    }

    public function setCreationYear(?int $creationYear): static
    {
        $this->creationYear = $creationYear;

        return $this;
    }

    public function getMinimumAge(): ?int
    {
        return $this->minimumAge;
    }

    public function setMinimumAge(?int $minimumAge): static
    {
        $this->minimumAge = $minimumAge;

        return $this;
    }

    public function getVenues(): ?string
    {
        return $this->venues;
    }

    public function setVenues(?string $venues): static
    {
        $this->venues = $venues;

        return $this;
    }

    public function getDurationMinutes(): ?int
    {
        return $this->durationMinutes;
    }

    public function setDurationMinutes(?int $durationMinutes): static
    {
        $this->durationMinutes = $durationMinutes;

        return $this;
    }

    public function getCatchphrase(): ?string
    {
        return $this->catchphrase;
    }

    public function setCatchphrase(?string $catchphrase): static
    {
        $this->catchphrase = $catchphrase;

        return $this;
    }

    public function getSynopsis(): ?string
    {
        return $this->synopsis;
    }

    public function setSynopsis(?string $synopsis): static
    {
        $this->synopsis = $synopsis;

        return $this;
    }

    public function getTeaserUrl(): ?string
    {
        return $this->teaserUrl;
    }

    /**
     * The teaser link in a form an iframe accepts: YouTube and Vimeo refuse to be
     * framed on their regular pages, so share/watch links are turned into embed links.
     */
    public function getTeaserEmbedUrl(): ?string
    {
        if (null === $this->teaserUrl) {
            return null;
        }

        $patterns = [
            '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|live/|embed/)|youtu\.be/)([\w-]{11})(?:[?&#](.*))?~i' => 'https://www.youtube.com/embed/%s',
            '~^https?://(?:www\.)?youtube-nocookie\.com/embed/([\w-]{11})~i' => 'https://www.youtube-nocookie.com/embed/%s',
            '~^https?://(?:www\.)?vimeo\.com/(\d+)~i' => 'https://player.vimeo.com/video/%s',
        ];
        foreach ($patterns as $pattern => $embed) {
            if (preg_match($pattern, $this->teaserUrl, $matches)) {
                $url = \sprintf($embed, $matches[1]);
                // Keep a start time (?t=90 / ?t=1m30s / ?start=90) when the link has one.
                if (str_contains($embed, 'youtube.com') && preg_match('~(?:^|&)(?:t|start)=(?:(\d+)m)?(\d+)s?(?:&|$)~', $matches[2] ?? '', $time)) {
                    $url .= '?start='.((int) $time[1] * 60 + (int) $time[2]);
                }

                return $url;
            }
        }

        return $this->teaserUrl;
    }

    public function setTeaserUrl(?string $teaserUrl): static
    {
        $this->teaserUrl = $teaserUrl;

        return $this;
    }

    public function getTeaserFile(): ?string
    {
        return $this->teaserFile;
    }

    public function setTeaserFile(?string $teaserFile): static
    {
        $this->teaserFile = $teaserFile;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getImageAlt(): ?string
    {
        return $this->imageAlt;
    }

    public function setImageAlt(?string $imageAlt): static
    {
        $this->imageAlt = $imageAlt;

        return $this;
    }

    public function getPressKit(): ?string
    {
        return $this->pressKit;
    }

    public function setPressKit(?string $pressKit): static
    {
        $this->pressKit = $pressKit;

        return $this;
    }

    public function getTechnicalRider(): ?string
    {
        return $this->technicalRider;
    }

    public function setTechnicalRider(?string $technicalRider): static
    {
        $this->technicalRider = $technicalRider;

        return $this;
    }

    public function getStandsTechnicalRider(): ?string
    {
        return $this->standsTechnicalRider;
    }

    public function setStandsTechnicalRider(?string $standsTechnicalRider): static
    {
        $this->standsTechnicalRider = $standsTechnicalRider;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getPressPhotos(): array
    {
        return $this->pressPhotos;
    }

    /**
     * @param list<string>|null $pressPhotos null when the admin removes every photo
     */
    public function setPressPhotos(?array $pressPhotos): static
    {
        $this->pressPhotos = array_values($pressPhotos ?? []);

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getGalleryPhotos(): array
    {
        return $this->galleryPhotos;
    }

    /**
     * @param list<string>|null $galleryPhotos null when the admin removes every photo
     */
    public function setGalleryPhotos(?array $galleryPhotos): static
    {
        $this->galleryPhotos = array_values($galleryPhotos ?? []);

        return $this;
    }

    /** Documents of the "Espace pro": key in the URL => label. */
    public const array PRO_DOCUMENT_LABELS = [
        'dossier-de-diffusion' => 'Dossier de diffusion',
        'fiche-technique' => 'Fiche technique',
        'fiche-technique-gradins' => 'Fiche technique gradins',
    ];

    /**
     * Documents of the "Espace pro" that have a file, by key in the URL.
     *
     * @return array<string, array{label: string, file: string}>
     */
    public function getProDocuments(): array
    {
        $documents = [];
        foreach ([
            'dossier-de-diffusion' => $this->pressKit,
            'fiche-technique' => $this->technicalRider,
            'fiche-technique-gradins' => $this->standsTechnicalRider,
        ] as $key => $file) {
            if (null !== $file && '' !== $file) {
                $documents[$key] = ['label' => self::PRO_DOCUMENT_LABELS[$key], 'file' => $file];
            }
        }

        return $documents;
    }

    /**
     * @return array{label: string, file: string}|null
     */
    public function getProDocument(string $key): ?array
    {
        return $this->getProDocuments()[$key] ?? null;
    }

    /**
     * @return Collection<int, ShowCredit>
     */
    public function getCredits(): Collection
    {
        return $this->credits;
    }

    public function addCredit(ShowCredit $credit): static
    {
        if (!$this->credits->contains($credit)) {
            $this->credits->add($credit);
            $credit->setShow($this);
        }

        return $this;
    }

    public function removeCredit(ShowCredit $credit): static
    {
        if ($this->credits->removeElement($credit) && $credit->getShow() === $this) {
            $credit->setShow(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, Performance> most recent first
     */
    public function getPerformances(): Collection
    {
        return $this->performances;
    }

    /**
     * Dates already played ("Quelques dates jouées"), most recent first.
     *
     * @return list<Performance>
     */
    public function getPastPerformances(\DateTimeImmutable $today): array
    {
        $today = $today->setTime(0, 0);
        $past = array_filter($this->performances->toArray(), static fn (Performance $performance): bool => $performance->getDate() < $today);
        // The collection is only sorted when loaded from the database.
        usort($past, static fn (Performance $a, Performance $b): int => $b->getDate() <=> $a->getDate());

        return $past;
    }

    public function addPerformance(Performance $performance): static
    {
        if (!$this->performances->contains($performance)) {
            $this->performances->add($performance);
            $performance->setShow($this);
        }

        return $this;
    }

    public function removePerformance(Performance $performance): static
    {
        if ($this->performances->removeElement($performance) && $performance->getShow() === $this) {
            $performance->setShow(null);
        }

        return $this;
    }

    /**
     * @return Collection<int, ShowPartner>
     */
    public function getPartners(): Collection
    {
        return $this->partners;
    }

    public function addPartner(ShowPartner $partner): static
    {
        if (!$this->partners->contains($partner)) {
            $this->partners->add($partner);
            $partner->setShow($this);
        }

        return $this;
    }

    public function removePartner(ShowPartner $partner): static
    {
        if ($this->partners->removeElement($partner) && $partner->getShow() === $this) {
            $partner->setShow(null);
        }

        return $this;
    }
}
