<?php

namespace App\Entity;

use App\Repository\InfractionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: InfractionRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Infraction
{
    public const TYPE_PENALITE = 'penalite';
    public const TYPE_AMENDE = 'amende';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['infraction:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "Le type d'infraction est obligatoire")]
    #[Assert\Choice(
        choices: [self::TYPE_PENALITE, self::TYPE_AMENDE],
        message: "Le type doit être 'penalite' ou 'amende'"
    )]
    #[Groups(['infraction:read'])]
    private ?string $type = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 1, max: 12, notInRangeMessage: "Les points doivent être entre 1 et 12")]
    #[Groups(['infraction:read'])]
    private ?int $points = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\Positive(message: "Le montant doit être positif")]
    #[Groups(['infraction:read'])]
    private ?string $montant = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le nom de la course est obligatoire")]
    #[Assert\Length(max: 255)]
    #[Groups(['infraction:read'])]
    private ?string $nomCourse = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: "La description est obligatoire")]
    #[Groups(['infraction:read'])]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['infraction:read'])]
    private ?\DateTimeInterface $dateInfraction = null;

    #[ORM\ManyToOne(inversedBy: 'infractions')]
    #[Groups(['infraction:read'])]
    private ?Pilote $pilote = null;

    #[ORM\ManyToOne(inversedBy: 'infractions')]
    #[Groups(['infraction:read'])]
    private ?Ecurie $ecurie = null;

    #[ORM\PrePersist]
    public function setDateInfractionValue(): void
    {
        if ($this->dateInfraction === null) {
            $this->dateInfraction = new \DateTime();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getPoints(): ?int
    {
        return $this->points;
    }

    public function setPoints(?int $points): static
    {
        $this->points = $points;
        return $this;
    }

    public function getMontant(): ?string
    {
        return $this->montant;
    }

    public function setMontant(?string $montant): static
    {
        $this->montant = $montant;
        return $this;
    }

    public function getNomCourse(): ?string
    {
        return $this->nomCourse;
    }

    public function setNomCourse(string $nomCourse): static
    {
        $this->nomCourse = $nomCourse;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getDateInfraction(): ?\DateTimeInterface
    {
        return $this->dateInfraction;
    }

    public function setDateInfraction(\DateTimeInterface $dateInfraction): static
    {
        $this->dateInfraction = $dateInfraction;
        return $this;
    }

    public function getPilote(): ?Pilote
    {
        return $this->pilote;
    }

    public function setPilote(?Pilote $pilote): static
    {
        $this->pilote = $pilote;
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
     * Valide qu'une infraction concerne soit un pilote soit une écurie
     */
    #[Assert\IsTrue(message: "Une infraction doit concerner soit un pilote soit une écurie")]
    public function isValidTarget(): bool
    {
        return ($this->pilote !== null && $this->ecurie === null) 
            || ($this->pilote === null && $this->ecurie !== null);
    }

    /**
     * Valide que les pénalités ont des points et les amendes un montant
     */
    #[Assert\IsTrue(message: "Une pénalité doit avoir des points et une amende doit avoir un montant")]
    public function isValidTypeData(): bool
    {
        if ($this->type === self::TYPE_PENALITE) {
            return $this->points !== null;
        }
        if ($this->type === self::TYPE_AMENDE) {
            return $this->montant !== null;
        }
        return true;
    }
}
