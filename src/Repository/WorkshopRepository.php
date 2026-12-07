<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Workshop;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Workshop>
 */
class WorkshopRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Workshop::class);
    }

    /**
     * The single row of the Ateliers page, created with the default title the first time.
     */
    public function get(): Workshop
    {
        $workshop = $this->findOneBy([], ['id' => 'ASC']);

        if (null === $workshop) {
            $workshop = new Workshop();
            $this->getEntityManager()->persist($workshop);
            $this->getEntityManager()->flush();
        }

        return $workshop;
    }
}
