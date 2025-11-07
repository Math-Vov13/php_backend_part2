<?php

namespace App\Entity;

use App\Repository\PiloteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: PiloteRepository::class)]
class Pilote
{
    public const STATUT_TITULAIRE = 'titulaire';
    public const STATUT_RESERVISTE = 'reserviste';
    public const STATUT_SUSPENDU = 'suspendu';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['pilote:read', 'ecurie:read', 'infraction:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: "Le prénom est obligatoire")]
    #[Assert\Length(max: 100)]
    #[Groups(['pilote:read', 'ecurie:read', 'infraction:read'])]
    private ?string $prenom = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: "Le nom est obligatoire")]
    #[Assert\Length(max: 100)]
    #[Groups(['pilote:read', 'ecurie:read', 'infraction:read'])]
    private ?string $nom = null;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 12, notInRangeMessage: "Les points doivent être entre 0 et 12")]
    #[Groups(['pilote:read', 'ecurie:read'])]
    private ?int $pointsLicence = 12;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: "La date de début en F1 est obligatoire")]
    #[Groups(['pilote:read', 'ecurie:read'])]
    private ?\DateTimeInterface $dateDebutF1 = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(
        choices: [self::STATUT_TITULAIRE, self::STATUT_RESERVISTE, self::STATUT_SUSPENDU],
        message: "Le statut doit être 'titulaire', 'reserviste' ou 'suspendu'"
    )]
    #[Groups(['pilote:read', 'ecurie:read'])]
    private ?string $statut = self::STATUT_TITULAIRE;

    #[ORM\ManyToOne(inversedBy: 'pilotes')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "L'écurie est obligatoire")]
    #[Groups(['pilote:read'])]
    private ?Ecurie $ecurie = null;

    #[ORM\OneToMany(mappedBy: 'pilote', targetEntity: Infraction::class)]
    private Collection $infractions;

    public function __construct()
    {
        $this->infractions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;
        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;
        return $this;
    }

    public function getPointsLicence(): ?int
    {
        return $this->pointsLicence;
    }

    public function setPointsLicence(int $pointsLicence): static
    {
        $this->pointsLicence = $pointsLicence;
        return $this;
    }

    public function getDateDebutF1(): ?\DateTimeInterface
    {
        return $this->dateDebutF1;
    }

    public function setDateDebutF1(\DateTimeInterface $dateDebutF1): static
    {
        $this->dateDebutF1 = $dateDebutF1;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;
        return $this;
    }

    public function getEcurie(): ?Ecurie
    {
        return $this->ecurie;
    }

    public function setEcurie(?Ecurie $ecurie): static
    {
        $this->ecurie = $ecurie;
        return $this;
    }

    /**
     * @return Collection<int, Infraction>
     */
    public function getInfractions(): Collection
    {
        return $this->infractions;
    }

    public function addInfraction(Infraction $infraction): static
    {
        if (!$this->infractions->contains($infraction)) {
            $this->infractions->add($infraction);
            $infraction->setPilote($this);
        }
        return $this;
    }

    public function removeInfraction(Infraction $infraction): static
    {
        if ($this->infractions->removeElement($infraction)) {
            if ($infraction->getPilote() === $this) {
                $infraction->setPilote(null);
            }
        }
        return $this;
    }

    #[Groups(['pilote:read', 'ecurie:read'])]
    public function getNomComplet(): string
    {
        return $this->prenom . ' ' . $this->nom;
    }
}
