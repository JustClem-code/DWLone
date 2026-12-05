<?php

namespace App\Service;

use App\Exception\NoAvailableLocationException;

use App\Entity\Package;
use App\Repository\BagRepository;
use App\Repository\LocationRepository;
use App\Repository\AisleRepository;
use App\Repository\PackageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

class SetPackageLocationService
{
  public function __construct(
    private EntityManagerInterface $entityManager,
    private PackageRepository $packageRepository,
    private LocationRepository $locationRepository,
    private AisleRepository $aisleRepository,
    private BagRepository $bagRepository,
    private Security $security
  ) {}


  public function setPackageLocation(Package $package): array
  {
    if (!$package->getLocation()) {
      $location = $this->packageRepository->findLocationBySamePostcode($package);

      if (!$location) {
        $groupPostcode = $this->packageRepository->findGroupPostcodes($package);
        $aisle = $groupPostcode->getAisle();

        if (!$aisle || !$aisle->isEnabled()) {
          $aisle = $this->aisleRepository->findByRandomAisleWithoutGroupPostcode();
          $groupPostcode->setAisle($aisle);
        }

        $location = $this->locationRepository->findOneByAisle($aisle);

        if (!$location) {
          throw new NoAvailableLocationException('No location available');
        }
      }

      if (!$location->getBag()) {
        $randomBag = $this->bagRepository->findRandomWithoutLocation();
        $location->setBag($randomBag);
      }

      $package->setLocation($location);
      $package->setBag($location->getBag());

      $this->entityManager->flush();
    }

    return [
      'package' => $package,
      'location' => $package->getLocation(),
    ];
  }

  public function setPackageUserStow(Package $package): array
  {
    $package->setUserStow($this->security->getUser());

    $this->entityManager->flush();

    return [
      'package' => $package,
      'location' => $package->getLocation(),
    ];
  }

  public function resetLocationsBagsPackages(): void
  {
    $packagesWithLocation = $this->packageRepository->findAllHasLocation();

    foreach ($packagesWithLocation as $package) {
      $package->setLocation(null);
      $package->setBag(null);
      $package->setUserStow(null);
    }

    $bagsWithLocation = $this->bagRepository->findAllHasLocation();

    foreach ($bagsWithLocation as $bag) {
      $bag->setLocation(null);
    }

    $this->entityManager->flush();
  }
}
