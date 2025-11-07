<?php

namespace App\Repository;

use App\Entity\Infraction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InfractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infraction::class);
    }

    /**
     * Récupère les infractions avec des filtres optionnels
     */
    public function findByFilters(?int $ecurieId = null, ?int $piloteId = null, ?string $date = null): array
    {
        $qb = $this->createQueryBuilder('i')
            ->leftJoin('i.pilote', 'p')
            ->leftJoin('i.ecurie', 'e')
            ->addSelect('p', 'e')
            ->orderBy('i.dateInfraction', 'DESC');

        if ($ecurieId !== null) {
            $qb->andWhere('i.ecurie = :ecurieId')
               ->setParameter('ecurieId', $ecurieId);
        }

        if ($piloteId !== null) {
            $qb->andWhere('i.pilote = :piloteId')
               ->setParameter('piloteId', $piloteId);
        }

        if ($date !== null) {
            $qb->andWhere('DATE(i.dateInfraction) = :date')
               ->setParameter('date', $date);
        }

        return $qb->getQuery()->getResult();
    }
}
