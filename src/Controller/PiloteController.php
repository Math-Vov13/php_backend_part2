<?php

namespace App\Controller;

use App\Repository\PiloteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Psr\Log\LoggerInterface;

#[Route('/api/pilote')]
class PiloteController extends AbstractController
{
    public function __construct(
        private SerializerInterface $serializer,
        private LoggerInterface $logger
    ) {}

    #[Route('', name: 'pilote_list', methods: ['GET'])]
    public function list(PiloteRepository $piloteRepository): JsonResponse
    {
        try {
            $pilotes = $piloteRepository->findAll();
            
            $json = $this->serializer->serialize(
                $pilotes,
                'json',
                ['groups' => 'pilote:read']
            );

            return new JsonResponse($json, Response::HTTP_OK, [], true);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des pilotes', [
                'error' => $e->getMessage()
            ]);
            return $this->json(
                ['error' => 'Une erreur est survenue'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    #[Route('/{id}', name: 'pilote_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, PiloteRepository $piloteRepository): JsonResponse
    {
        try {
            $pilote = $piloteRepository->find($id);

            if (!$pilote) {
                return $this->json(
                    ['error' => 'Pilote non trouvé'],
                    Response::HTTP_NOT_FOUND
                );
            }

            $json = $this->serializer->serialize(
                $pilote,
                'json',
                ['groups' => 'pilote:read']
            );

            return new JsonResponse($json, Response::HTTP_OK, [], true);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération du pilote', [
                'pilote_id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->json(
                ['error' => 'Une erreur est survenue'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
