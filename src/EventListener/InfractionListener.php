<?php

namespace App\EventListener;

use App\Entity\Infraction;
use App\Entity\Pilote;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Psr\Log\LoggerInterface;

class InfractionListener
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Se déclenche après l'ajout d'une infraction
     * Vérifie si le pilote doit être suspendu (au bout de 0 point de licence)
     */
    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();

        // Vérifie si l'entité est une infraction de type pénalité pour un pilote
        if (!$entity instanceof Infraction) {
            return;
        }

        if ($entity->getType() !== Infraction::TYPE_PENALITE) {
            return;
        }

        $pilote = $entity->getPilote();
        if ($pilote === null) {
            return;
        }

        // Vérifie les points de licence
        if ($pilote->getPointsLicence() < 1) {
            $this->suspendPilote($pilote, $args);
        }
    }

    /**
     * Suspendre le pilote
     */
    private function suspendPilote(Pilote $pilote, PostPersistEventArgs $args): void
    {
        $ancienStatut = $pilote->getStatut();
        $pilote->setStatut(Pilote::STATUT_SUSPENDU);

        $entityManager = $args->getObjectManager();
        $entityManager->persist($pilote);
        $entityManager->flush();

        $this->logger->warning(
            'Pilote suspendu automatiquement',
            [
                'pilote_id' => $pilote->getId(),
                'pilote_nom' => $pilote->getNomComplet(),
                'points_restants' => $pilote->getPointsLicence(),
                'ancien_statut' => $ancienStatut,
                'nouveau_statut' => $pilote->getStatut()
            ]
        );
    }
}
