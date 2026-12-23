<?php

namespace App\Repository;

use App\Entity\DeliveryPerson;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeliveryPerson>
 */
class DeliveryPersonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeliveryPerson::class);
    }

    public function toArray(DeliveryPerson $deliveryPerson): array
    {
        return [
            'id' => $deliveryPerson->getId(),
            'name' => $deliveryPerson->getUsername(),
            'company' => $deliveryPerson->getCompany() ? $deliveryPerson->getCompany()->getName() : null,
            'deliveryVan' => $deliveryPerson->getDeliveryVan() ?  $deliveryPerson->getDeliveryVan()->getVehicleRegistration() : null,
        ];
    }

    public function findOneWithoutRoad(): ?DeliveryPerson
    {
        return $this->createQueryBuilder('dp')
            ->where('dp.road IS NULL')
            ->orderBy('dp.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    //    /**
    //     * @return DeliveryPerson[] Returns an array of DeliveryPerson objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('d.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?DeliveryPerson
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
