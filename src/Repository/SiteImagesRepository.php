<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\SiteImages;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SiteImages>
 */
class SiteImagesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SiteImages::class);
    }

    /**
     * The single row, created empty the first time.
     */
    public function get(): SiteImages
    {
        $images = $this->findOneBy([], ['id' => 'ASC']);

        if (null === $images) {
            $images = new SiteImages();
            $this->getEntityManager()->persist($images);
            $this->getEntityManager()->flush();
        }

        return $images;
    }
}
