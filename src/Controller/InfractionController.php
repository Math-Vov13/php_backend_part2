<?php

namespace App\Controller;

use App\Entity\Infraction;
use App\Repository\InfractionRepository;
use App\Repository\PiloteRepository;
use App\Repository\EcurieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Psr\Log\LoggerInterface;

#[Route('/api/infraction')]
class InfractionController extends AbstractController
{
    public function __construct(
        private SerializerInterface $serializer,
        private LoggerInterface $logger
    ) {}

    #[Route('', name: 'infraction_list', methods: ['GET'])]
    public function list(Request $request, InfractionRepository $infractionRepository): JsonResponse
    {
        try {
            // Récupération des filtres depuis la query string
            $ecurieId = $request->query->get('ecurie');
            $piloteId = $request->query->get('pilote');
            $date = $request->query->get('date');

            // Validation des types
            if ($ecurieId !== null && !ctype_digit($ecurieId)) {
                return $this->json(
                    ['error' => 'Le paramètre "ecurie" doit être un entier'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            if ($piloteId !== null && !ctype_digit($piloteId)) {
                return $this->json(
                    ['error' => 'Le paramètre "pilote" doit être un entier'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            if ($date !== null && !\DateTime::createFromFormat('Y-m-d', $date)) {
                return $this->json(
                    ['error' => 'Le paramètre "date" doit être au format Y-m-d (ex: 2024-01-31)'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Conversion en int si nécessaire
            $ecurieId = $ecurieId !== null ? (int) $ecurieId : null;
            $piloteId = $piloteId !== null ? (int) $piloteId : null;

            $infractions = $infractionRepository->findByFilters($ecurieId, $piloteId, $date);

            $json = $this->serializer->serialize(
                $infractions,
                'json',
                ['groups' => 'infraction:read']
            );

            return new JsonResponse($json, Response::HTTP_OK, [], true);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la récupération des infractions', [
                'filters' => [
                    'ecurie' => $ecurieId ?? null,
                    'pilote' => $piloteId ?? null,
                    'date' => $date ?? null
                ],
                'error' => $e->getMessage()
            ]);
            return $this->json(
                ['error' => 'Une erreur est survenue'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    #[Route('', name: 'infraction_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        PiloteRepository $piloteRepository,
        EcurieRepository $ecurieRepository
    ): JsonResponse {
        try {
            $data = json_decode($request->getContent(), true);

            if ($data === null) {
                return $this->json(
                    ['error' => 'Données JSON invalides'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Validation des champs requis
            if (!isset($data['type'])) {
                return $this->json(
                    ['error' => 'Le champ "type" est requis'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            if (!isset($data['nomCourse'])) {
                return $this->json(
                    ['error' => 'Le champ "nomCourse" est requis'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            if (!isset($data['description'])) {
                return $this->json(
                    ['error' => 'Le champ "description" est requis'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Création de l'infraction
            $infraction = new Infraction();
            $infraction->setType($data['type']);
            $infraction->setNomCourse($data['nomCourse']);
            $infraction->setDescription($data['description']);

            // Gestion du type pénalité
            if ($data['type'] === Infraction::TYPE_PENALITE) {
                if (!isset($data['points'])) {
                    return $this->json(
                        ['error' => 'Le champ "points" est requis pour une pénalité'],
                        Response::HTTP_BAD_REQUEST
                    );
                }
                $infraction->setPoints($data['points']);
            }

            // Gestion du type amende
            if ($data['type'] === Infraction::TYPE_AMENDE) {
                if (!isset($data['montant'])) {
                    return $this->json(
                        ['error' => 'Le champ "montant" est requis pour une amende'],
                        Response::HTTP_BAD_REQUEST
                    );
                }
                $infraction->setMontant($data['montant']);
            }

            // Association pilote ou écurie
            if (isset($data['pilote'])) {
                $pilote = $piloteRepository->find($data['pilote']);
                if (!$pilote) {
                    return $this->json(
                        ['error' => 'Pilote non trouvé'],
                        Response::HTTP_NOT_FOUND
                    );
                }
                $infraction->setPilote($pilote);

                // Si c'est une pénalité, retirer les points du pilote
                if ($data['type'] === Infraction::TYPE_PENALITE) {
                    $nouveauxPoints = $pilote->getPointsLicence() - $data['points'];
                    $pilote->setPointsLicence(max(0, $nouveauxPoints));
                }
            } elseif (isset($data['ecurie'])) {
                $ecurie = $ecurieRepository->find($data['ecurie']);
                if (!$ecurie) {
                    return $this->json(
                        ['error' => 'Écurie non trouvée'],
                        Response::HTTP_NOT_FOUND
                    );
                }
                $infraction->setEcurie($ecurie);
            } else {
                return $this->json(
                    ['error' => 'Une infraction doit concerner soit un pilote soit une écurie'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Validation de l'entité
            $errors = $validator->validate($infraction);
            if (count($errors) > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $errorMessages[] = $error->getMessage();
                }
                return $this->json(
                    ['errors' => $errorMessages],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $entityManager->persist($infraction);
            $entityManager->flush();

            $this->logger->info('Infraction créée', [
                'infraction_id' => $infraction->getId(),
                'type' => $infraction->getType(),
                'pilote_id' => $infraction->getPilote()?->getId(),
                'ecurie_id' => $infraction->getEcurie()?->getId()
            ]);

            $json = $this->serializer->serialize(
                $infraction,
                'json',
                ['groups' => 'infraction:read']
            );

            return new JsonResponse($json, Response::HTTP_CREATED, [], true);
        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la création de l\'infraction', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->json(
                ['error' => 'Une erreur est survenue'],
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
