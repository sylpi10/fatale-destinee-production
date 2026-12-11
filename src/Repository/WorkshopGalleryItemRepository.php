<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\WorkshopGalleryItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WorkshopGalleryItem>
 */
class WorkshopGalleryItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkshopGalleryItem::class);
    }
}
