<?php

namespace App\Entity;

use App\Repository\DeliveryVanRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeliveryVanRepository::class)]
class DeliveryVan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $vehicleRegistration = null;

    #[ORM\OneToOne(mappedBy: 'DeliveryVan', cascade: ['persist', 'remove'])]
    private ?DeliveryPerson $deliveryPerson = null;

    #[ORM\Column]
    private ?bool $grounded = null;

    #[ORM\ManyToOne(inversedBy: 'deliveryVans')]
    private ?DeliveryCompany $DeliveryCompany = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVehicleRegistration(): ?string
    {
        return $this->vehicleRegistration;
    }

    public function setVehicleRegistration(string $vehicleRegistration): static
    {
        $this->vehicleRegistration = $vehicleRegistration;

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
            $this->deliveryPerson->setDeliveryVan(null);
        }

        // set the owning side of the relation if necessary
        if ($deliveryPerson !== null && $deliveryPerson->getDeliveryVan() !== $this) {
            $deliveryPerson->setDeliveryVan($this);
        }

        $this->deliveryPerson = $deliveryPerson;

        return $this;
    }

    public function isGrounded(): ?bool
    {
        return $this->grounded;
    }

    public function setGrounded(bool $grounded): static
    {
        $this->grounded = $grounded;

        return $this;
    }

    public function getDeliveryCompany(): ?DeliveryCompany
    {
        return $this->DeliveryCompany;
    }

    public function setDeliveryCompany(?DeliveryCompany $DeliveryCompany): static
    {
        $this->DeliveryCompany = $DeliveryCompany;

        return $this;
    }
}
