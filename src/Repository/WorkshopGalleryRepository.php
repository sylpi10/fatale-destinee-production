<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WorkshopGallery;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WorkshopGallery>
 */
class WorkshopGalleryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkshopGallery::class);
    }
}
