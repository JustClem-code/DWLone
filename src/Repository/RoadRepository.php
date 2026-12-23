<?php

namespace App\Repository;

use App\Repository\Trait\RepositoryTrait;

use App\Entity\Road;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

use App\Repository\BagRepository;
use App\Repository\RoadPartRepository;
use App\Repository\DeliveryPersonRepository;

/**
 * @extends ServiceEntityRepository<Road>
 */
class RoadRepository extends ServiceEntityRepository
{
  use RepositoryTrait;

  public function __construct(
    ManagerRegistry $registry,
    private RoadPartRepository $roadPartRepository,
    private DeliveryPersonRepository $deliveryPersonRepository,
  ) {
    parent::__construct($registry, Road::class);
  }

  public function toArray(Road $road): array
  {
    return [
      'id' => $road->getId(),
      'name' => $road->getName(),
      'stagging' => $road->getStagging(),
      'roadParts' => $this->transFormEntities($road->getRoadParts(), [$this->roadPartRepository, 'toArrayRoadOriented']),
      'deliveryPerson' => $road->getDeliveryPerson() ? $this->deliveryPersonRepository->toArray($road->getDeliveryPerson()) : null,
    ];
  }

  private function findAllOrderedByName(): array
  {
    return $this->createQueryBuilder('r')
      ->orderBy('r.name', 'ASC')
      ->getQuery()
      ->getResult();
  }

  public function findAllWithNoDeliveryPerson(): array
  {
    return $this->createQueryBuilder('r')
      ->leftJoin('r.deliveryPerson', 'dp')
      ->where('dp.id IS NULL')
      ->getQuery()
      ->getResult();
  }

  public function transformSomeOrderedByName(array $entities): array
  {
    return $this->transformEntitiesNoSorting($entities, [$this, 'toArray']);
  }

  // Not used
  public function transformAllOrderedByName(): array
  {
    return $this->transformEntitiesNoSorting($this->findAllOrderedByName(), [$this, 'toArray']);
  }

  //    /**
  //     * @return Road[] Returns an array of Road objects
  //     */
  //    public function findByExampleField($value): array
  //    {
  //        return $this->createQueryBuilder('r')
  //            ->andWhere('r.exampleField = :val')
  //            ->setParameter('val', $value)
  //            ->orderBy('r.id', 'ASC')
  //            ->setMaxResults(10)
  //            ->getQuery()
  //            ->getResult()
  //        ;
  //    }

  //    public function findOneBySomeField($value): ?Road
  //    {
  //        return $this->createQueryBuilder('r')
  //            ->andWhere('r.exampleField = :val')
  //            ->setParameter('val', $value)
  //            ->getQuery()
  //            ->getOneOrNullResult()
  //        ;
  //    }
}
