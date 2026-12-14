<?php

namespace App\Entity;

use App\Repository\RoadRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RoadRepository::class)]
class Road
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  #[ORM\Column(length: 255)]
  private ?string $name = null;

  #[ORM\OneToOne(inversedBy: 'road')]
  private ?Stagging $stagging = null;

  /**
   * @var Collection<int, RoadPart>
   */
  #[ORM\OneToMany(targetEntity: RoadPart::class, mappedBy: 'road', orphanRemoval: true)]
  private Collection $roadParts;

  #[ORM\OneToOne(mappedBy: 'road', cascade: ['persist', 'remove'])]
  private ?DeliveryPerson $deliveryPerson = null;

  public function __construct()
  {
    $this->roadParts = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getName(): ?string
  {
    return $this->name;
  }

  public function setName(string $name): static
  {
    $this->name = $name;

    return $this;
  }

  public function getStagging(): ?Stagging
  {
    return $this->stagging;
  }

  public function setStagging(?Stagging $stagging): static
  {
    $this->stagging = $stagging;

    return $this;
  }

  /**
   * @return Collection<int, RoadPart>
   */
  public function getRoadParts(): Collection
  {
    return $this->roadParts;
  }

  public function addRoadPart(RoadPart $roadPart): static
  {
    if (!$this->roadParts->contains($roadPart)) {
      $this->roadParts->add($roadPart);
      $roadPart->setRoad($this);
    }

    return $this;
  }

  public function removeRoadPart(RoadPart $roadPart): static
  {
    if ($this->roadParts->removeElement($roadPart)) {
      // set the owning side to null (unless already changed)
      if ($roadPart->getRoad() === $this) {
        $roadPart->setRoad(null);
      }
    }

    return $this;
  }

  public function getDeliveryPerson(): ?DeliveryPerson
  {
      return $this->deliveryPerson;
  }

  public function setDeliveryPerson(?DeliveryPerson $deliveryPerson): static
  {
      // unset the owning side of the relation if necessary
      if ($deliveryPerson === null && $this->deliveryPerson !== null) {
          $this->deliveryPerson->setRoad(null);
      }

      // set the owning side of the relation if necessary
      if ($deliveryPerson !== null && $deliveryPerson->getRoad() !== $this) {
          $deliveryPerson->setRoad($this);
      }

      $this->deliveryPerson = $deliveryPerson;

      return $this;
  }
}
