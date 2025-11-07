<?php

namespace App\Controller;

use App\Entity\Ecurie;
use App\Repository\EcurieRepository;
use App\Repository\PiloteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Psr\Log\LoggerInterface;

#[Route('/api/ecurie')]
class EcurieController extends AbstractController
{
    public function __construct(
        private SerializerInterface $serializer,
        private LoggerInterface $logger
    ) {}

    #[Route('', name: 'ecurie_list', methods: ['GET'])]
    public function list(EcurieRepository $ecurieRepository): JsonResponse
    {
        try {
            $ecuries = $ecurieRepository->findAll();
            
            $json = $this->serializer->serialize(
                $ecuries,
                'json',
                ['groups' => 'ecurie:read']
            );

            return new JsonResponse($json, Response::HTTP_OK, [], true);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des écuries', [
                'error' => $e->getMessage()
            ]);
            return $this->json(
                ['error' => 'Une erreur est survenue'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    #[Route('/{id}', name: 'ecurie_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, EcurieRepository $ecurieRepository): JsonResponse
    {
        try {
            $ecurie = $ecurieRepository->find($id);

            if (!$ecurie) {
                return $this->json(
                    ['error' => 'Écurie non trouvée'],
                    Response::HTTP_NOT_FOUND
                );
            }

            $json = $this->serializer->serialize(
                $ecurie,
                'json',
                ['groups' => 'ecurie:read']
            );

            return new JsonResponse($json, Response::HTTP_OK, [], true);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération de l\'écurie', [
                'ecurie_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->json(
                ['error' => 'Une erreur est survenue'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    #[Route('/{id}/pilotes', name: 'ecurie_update_pilotes', requirements: ['id' => '\d+'], methods: ['PUT'])]
    #[IsGranted('ROLE_ADMIN')]
    public function updatePilotes(
        int $id,
        Request $request,
        EcurieRepository $ecurieRepository,
        PiloteRepository $piloteRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        try {
            $ecurie = $ecurieRepository->find($id);

            if (!$ecurie) {
                return $this->json(
                    ['error' => 'Écurie non trouvée'],
                    Response::HTTP_NOT_FOUND
                );
            }

            $data = json_decode($request->getContent(), true);

            if (!isset($data['pilotes']) || !is_array($data['pilotes'])) {
                return $this->json(
                    ['error' => 'Le champ "pilotes" est requis et doit être un tableau d\'IDs'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Retirer tous les pilotes actuels de l'écurie
            foreach ($ecurie->getPilotes() as $pilote) {
                $pilote->setEcurie(null);
            }

            // Ajouter les nouveaux pilotes
            foreach ($data['pilotes'] as $piloteId) {
                if (!is_int($piloteId)) {
                    return $this->json(
                        ['error' => 'Les IDs des pilotes doivent être des entiers'],
                        Response::HTTP_BAD_REQUEST
                    );
                }

                $pilote = $piloteRepository->find($piloteId);
                if (!$pilote) {
                    return $this->json(
                        ['error' => "Pilote avec l'ID $piloteId non trouvé"],
                        Response::HTTP_NOT_FOUND
                    );
                }

                $pilote->setEcurie($ecurie);
                $entityManager->persist($pilote);
            }

            $entityManager->flush();

            $this->logger->info('Pilotes de l\'écurie mis à jour', [
                'ecurie_id' => $id,
                'nouveaux_pilotes' => $data['pilotes']
            ]);

            $json = $this->serializer->serialize(
                $ecurie,
                'json',
                ['groups' => 'ecurie:read']
            );

            return new JsonResponse($json, Response::HTTP_OK, [], true);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la mise à jour des pilotes', [
                'ecurie_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->json(
                ['error' => 'Une erreur est survenue'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
