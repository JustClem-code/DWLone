<?php

namespace App\Controller;

use App\Repository\Trait\RepositoryTrait;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

use App\Repository\TruckRepository;
use App\Repository\DockRepository;
use App\Repository\PalletRepository;
use App\Repository\PackageRepository;
use App\Repository\RoadRepository;
use App\Repository\PostcodesRepository;
use App\Repository\GroupPostcodesRepository;
use App\Repository\AisleRepository;
use App\Repository\RoadPartRepository;
use App\Repository\CartRepository;
use App\Repository\BagRepository;
use App\Repository\StaggingRepository;
use App\Repository\DeliveryPersonRepository;

use App\Service\LocationArrayTransformerService;
use App\Service\SetPackageLocationService;

use App\Entity\Road;
use App\Entity\RoadPart;
use App\Entity\Bag;
use App\Entity\Location;

use Symfony\Bundle\SecurityBundle\Security;

final class DashboardController extends AbstractController
{
  public function __construct(
    private Security $security,
    private TruckRepository $truckRepository,
    private DockRepository $dockRepository,
    private PalletRepository $palletRepository,
    private LocationArrayTransformerService $locationArrayTransformerService,
    private SetPackageLocationService $setPackageLocationService,
    private PackageRepository $packageRepository,
    private RoadRepository $roadRepository,
    private GroupPostcodesRepository $groupPostcodesRepository,
    private AisleRepository $aisleRepository,
    private PostcodesRepository $postcodesRepository,
    private RoadPartRepository $roadPartRepository,
    private CartRepository $cartRepository,
    private BagRepository $bagRepository,
    private StaggingRepository $staggingRepository,
    private DeliveryPersonRepository $deliveryPersonRepository,
    private EntityManagerInterface $entityManager,
  ) {}

  use RepositoryTrait;

  #[Route('/', name: 'app_dashboard')]
  public function index(): Response
  {
    return $this->render('dashboard/index.html.twig', [
      'controller_name' => 'DashboardController',
    ]);
  }

  // Dashboard Response

  private function buildDashboardResponse(
    array $sections = [],
    array $sectionData = []
  ): Response {
    $data = [];

    if (in_array('locations', $sections, true)) {
      $data['locations'] = $this->locationArrayTransformerService
        ->transformAllBagOriented();
    }

    if (in_array('impactedLocations', $sections, true)) {
      $data['impactedLocations'] = $this->locationArrayTransformerService
        ->transformSomeBagOriented($sectionData['impactedLocations'] ?? []);
    }

    if (in_array('processDatas', $sections, true)) {
      $data['processDatas'] = $this->processDatas();
    }

    if (in_array('yardTruckStats', $sections, true)) {
      $data['yardTruckStats'] = $this->yardTruckStats();
    }

    if (in_array('unloadingStats', $sections, true)) {
      $data['unloadingStats'] = $this->unloadingStats();
    }

    if (in_array('allPackagesStats', $sections, true)) {
      $data['allPackagesStats'] = $this->packagesStats();
    }

    if (in_array('allRoadParts', $sections, true)) {
      $data['allRoadParts'] = $this->allRoadParts();
    }

    if (in_array('impactedRoadParts', $sections, true)) {
      $data['impactedRoadParts'] = $this->roadPartRepository
        ->transformSomeOrderedByName($sectionData['impactedRoadParts'] ?? []);
    }

    return $this->json($data);
  }

  // Setting process

  private function processDatas(): array
  {
    return [
      'allGroupPostcodes' => $this->groupPostcodes(),
      'allAisles' => $this->aisles(),
    ];
  }

  private function processIsRunning(): Bool
  {
    return count(
      $this->packageRepository->findAllHasLocation()
    ) > 0;
  }

  private function groupPostcodes(): array
  {
    return $this->groupPostcodesRepository->transformAll();
  }

  private function aisles(): array
  {
    return $this->aisleRepository->transformAll();
  }

  #[Route('/getprocessdatas', name: 'get_process_datas', methods: ['GET'])]
  public function getProcessDatas(): Response
  {
    return $this->json($this->processDatas());
  }

  #[Route('/setAisleToGroup/{id}', name: 'set_aisle_to_group')]
  public function setAisleToGroup(int $id, Request $request): Response
  {

    if ($this->processIsRunning()) {
      return $this->json(['error' => 'Process is running. Please wait.'], 404);
    }

    $formData = $request->getPayload()->get('id');

    $aisle = $this->findOrNull($this->aisleRepository, $id);

    if (!$aisle) {
      return $this->json(['error' => 'No aisle available'], 404);
    }

    if (!$aisle->isEnabled()) {
      return $this->json(['error' => 'Aisle is disabled'], 404);
    }

    $groupPostcodes = $this->findOrNull($this->groupPostcodesRepository, $formData);

    if (!$groupPostcodes) {
      return $this->json(['error' => 'No group postcodes available'], 404);
    }
    $previousAisle = $groupPostcodes->getAisle() ? $groupPostcodes->getAisle() : null;

    $groupPostcodes->setAisle($aisle);

    $this->entityManager->flush();

    return $this->json([
      'groupPostcodes' => $this->groupPostcodesRepository->toArray($groupPostcodes),
      'aisle' => $aisle ? $this->aisleRepository->toArray($aisle) : null,
      'previousAisle' => $previousAisle ? $this->aisleRepository->toArray($previousAisle) : null,
    ]);
  }

  #[Route('/movePostCode/{id}', name: 'move_postcode')]
  public function movePostCode(int $id, Request $request): Response
  {

    if ($this->processIsRunning()) {
      return $this->json(['error' => 'Process is running. Please wait.'], 404);
    }

    $formData = $request->getPayload()->get('id');
    $postCodes = $this->postcodesRepository->find($id);

    $groupPostcodes = $this->findOrNull($this->groupPostcodesRepository, $formData);

    if (!$postCodes) {
      return $this->json(['error' => 'No postcodes available'], 404);
    }

    $postCodes->setGroupPostcodes($groupPostcodes);

    $this->entityManager->flush();

    return $this->json($this->postcodesRepository->toArray($postCodes));
  }

  // Yard truck and unloading

  private function yardTruckStats(): array
  {
    return [
      'expectedTrucks' => count(
        $this->truckRepository->findAll()
      ),
      'expectedPallets' => count(
        $this->palletRepository->findAll()
      ),
      'waitingTrucks' => count(
        $this->truckRepository->findAllWithoutDock()
      ),
      'processedTrucks' => count(
        $this->truckRepository->findAllOut()
      ) + count(
        $this->truckRepository->findAllWithDock()
      ),
    ];
  }

  private function unloadingStats(): array
  {
    return [
      'waitingPallets' => count(
        $this->palletRepository->findAllWithoutUser()
      ),
      'waitingPalletsDocked' => count(
        $this->palletRepository->findAllWithoutUserInTruckDocked()
      ),
      'unloadingPallets' => count(
        $this->palletRepository->findAllWithUser()
      ),
      'unloadingPalletsClean' => count(
        $this->palletRepository->findAllWithUserAndWithoutPackageInducted()
      ),
    ];
  }

  private function dockingAllTrucks(): void
  {
    $trucks = $this->truckRepository->findAllWithoutDock();

    foreach ($trucks as $truck) {
      $dock = $this->dockRepository->findFirstWithNoTruck();

      $truck->dockTruck($dock, $this->security->getUser());

      $this->entityManager->flush();
    }
  }

  private function unloadingAllPallets(): void
  {
    $pallets = $this->palletRepository->findAllWithoutUserInTruckDocked();

    foreach ($pallets as $pallet) {
      $pallet->setUserId($this->security->getUser());
    }

    $this->entityManager->flush();
  }

  #[Route('/getyardtruckstats', name: 'get_yard_truck_stats', methods: ['GET'])]
  public function getYardTruckStats(): Response
  {
    return $this->json($this->yardTruckStats());
  }

  #[Route('/getunloadingstats', name: 'get_unloading_stats', methods: ['GET'])]
  public function getUnloadingStats(): Response
  {
    return $this->json($this->unloadingStats());
  }

  #[Route('/automaticdockingtrucks', name: 'automatic_docking_trucks', methods: ['POST'])]
  public function automaticDockingTrucks(): Response
  {
    $this->dockingAllTrucks();

    return $this->buildDashboardResponse(['yardTruckStats', 'unloadingStats']);
  }

  #[Route('/automaticunloadingpallets', name: 'automatic_unloading_pallets', methods: ['POST'])]
  public function automaticUnloadingPallets(): Response
  {
    $this->unloadingAllPallets();

    return $this->buildDashboardResponse(['unloadingStats', 'allPackagesStats']);
  }

  #[Route('/autodockingandunloading', name: 'auto_docking_and_unloading', methods: ['POST'])]
  public function autoDockingAndUnloading(): Response
  {
    $this->dockingAllTrucks();
    $this->unloadingAllPallets();

    return $this->buildDashboardResponse(['yardTruckStats', 'unloadingStats', 'allPackagesStats']);
  }

  #[Route('/resetdockingandunloading', name: 'reset_docking_and_unloading', methods: ['POST'])]
  public function resetDockingAndUnloading(): Response
  {
    $pallets = $this->palletRepository->findAllWithUserAndWithoutPackageInducted();


    foreach ($pallets as $pallet) {

      $packages = $pallet->getPackages();

      $hasLocation = false;

      foreach ($packages as $package) {
        if ($package->getLocation() !== null) {
          $hasLocation = true;
          break;
        }
      }

      if ($hasLocation) {
        return $this->json(['error' => 'Some packages arre inducted'], 404);
      }

      $pallet->setUserId(null);
      $this->entityManager->flush();
    }

    $trucks = $this->truckRepository->findAll();

    foreach ($trucks as $truck) {
      $truck->resetTruck();
      $this->entityManager->flush();
    }

    return $this->buildDashboardResponse(['yardTruckStats', 'unloadingStats', 'allPackagesStats']);
  }

  // Induct and Stow

  private function packagesStats(): array
  {
    return [
      'allPackagesNumber' => count(
        $this->packageRepository->findAllFromPalletsWithUser()
      ),
      'packagesWithoutLocationNumber' => count(
        $this->packageRepository->findAllWithoutLocationFromPalletsWithUser()
      ),
      'packagesWithLocationNotStowedNumber' => count(
        $this->packageRepository->findAllWithLocationAndNotStowed()
      ),
      'packagesWithLocationNumber' => count(
        $this->packageRepository->findAllHasLocation()
      ),
      'packagesWithLocationAndStowedNumber' => count(
        $this->packageRepository->findAllWithLocationAndStowed()
      ),
    ];
  }

  private function inductAllPackages(): array
  {
    $packages = $this->packageRepository
      ->findAllWithoutLocationFromPalletsWithUser();

    $impactedLocations = [];

    foreach ($packages as $package) {
      ['location' => $location] = $this->setPackageLocationService->setPackageLocation($package);

      if ($location instanceof Location) {
        $impactedLocations[$location->getId()] = $location;
      }
    }

    return array_values($impactedLocations);
  }

  private function stowAllPackages(): array
  {
    $packages = $this->packageRepository->findAllWithLocationAndNotStowed();

    $impactedLocations = [];

    foreach ($packages as $package) {
      ['location' => $location] = $this->setPackageLocationService->setPackageUserStow($package);

      if ($location instanceof Location) {
        $impactedLocations[$location->getId()] = $location;
      }
    }

    return array_values($impactedLocations);
  }

  #[Route('/getPackagesStats', name: 'get_packages_stats', methods: ['GET'])]
  public function getPackagesStats(): Response
  {
    return $this->json($this->packagesStats());
  }

  #[Route('/automaticinduction', name: 'automatic_induction', methods: ['POST'])]
  public function automaticInduction(): Response
  {
    $impactedLocations = $this->inductAllPackages();

    return $this->buildDashboardResponse(
      ['allPackagesStats', 'impactedLocations', 'unloadingStats'],
      ['impactedLocations' => $impactedLocations]
    );
  }

  #[Route('/automaticstow', name: 'automatic_stow', methods: ['POST'])]
  public function automaticStow(): Response
  {
    $impactedLocations = $this->stowAllPackages();

    return $this->buildDashboardResponse(
      ['allPackagesStats', 'impactedLocations'],
      ['impactedLocations' => $impactedLocations]
    );
  }

  #[Route('/autoinductionandstow', name: 'auto_induction_and_stow', methods: ['POST'])]
  public function autoInductionAndStow(): Response
  {

    $impactedLocations = [];

    foreach (
      array_merge(
        $this->inductAllPackages(),
        $this->stowAllPackages()
      ) as $location
    ) {
      $impactedLocations[$location->getId()] = $location;
    }

    $impactedLocations = array_values($impactedLocations);

    return $this->buildDashboardResponse(
      ['allPackagesStats', 'impactedLocations', 'yardTruckStats'],
      ['impactedLocations' => $impactedLocations]
    );
  }

  #[Route('/hardResetLocationsBagsPackages', name: 'hard_reset_locations_bags_packages', methods: ['POST'])]
  public function hardResetLocationsBagsPackages(): Response
  {
    $this->setPackageLocationService->resetLocationsBagsPackages();

    return $this->buildDashboardResponse(['allPackagesStats', 'locations', 'yardTruckStats']);
  }

  // Bags processing

  #[Route('/getBagsInLocations', name: 'get_bags_in_locations_list', methods: ['GET'])]
  public function getBagsInLocations(): Response
  {
    return $this->json($this->locationArrayTransformerService->transformAllBagOriented());
  }

  #[Route('/toggleaisle/{id}', name: 'toggle_aisle')]
  public function toggleAisle(int $id): Response
  {
    $aisle = $this->aisleRepository->find($id);

    if (!$aisle) {
      return $this->json(['error' => 'No aisle available'], 404);
    }

    if ($this->processIsRunning()) {
      return $this->json(['error' => 'Process is running. Please wait.'], 404);
    }

    $aisle->setEnabled(!$aisle->isEnabled());

    $this->entityManager->flush();

    return $this->buildDashboardResponse(
      ['impactedLocations', 'processDatas'],
      ['impactedLocations' => $aisle->getLocations()->toArray()]
    );
  }

  // Picking

  private function resetPicking(RoadPart $roadPart): void
  {
    $roadPart->getCart()?->setRoadPart(null);
    foreach ($roadPart->getBags() as $bag) {
      $bag->setPicked(false);
    }
    $roadPart->resetPickingState();
  }

  private function someBagPicked(iterable $bags): bool
  {
    return !empty(iterator_to_array($bags)) && array_any(
      iterator_to_array($bags),
      fn($bag) => $bag->isPicked()
    );
  }

  private function getImpactedLocationsFromBags(array $bags): array
  {
    $impactedLocations = [];

    foreach ($bags as $bag) {
      $impactedLocations[$bag->getLocation()->getId()] = $bag->getLocation();
    }

    return $impactedLocations;
  }

  private function allRoadParts(): array
  {
    return $this->roadPartRepository->transformAllOrderedByName();
  }

  #[Route('/getAllRoadParts', name: 'get_all_road_parts', methods: ['GET'])]
  public function getAllRoadParts(): Response
  {
    return $this->json($this->allRoadParts());
  }

  #[Route('/resetRoadPart/{id}', name: 'reset_road_part')]
  public function resetRoadPart(int $id): Response
  {
    $roadPart = $this->roadPartRepository->find($id);

    if (!$roadPart) {
      return $this->json(['error' => 'No road part available'], 404);
    }

    if ($this->someBagPicked($roadPart->getBags())) {
      return $this->json(['error' => 'Some bags is picked'], 404);
    }

    $this->resetPicking($roadPart);

    $this->entityManager->flush();

    return $this->json($this->roadPartRepository->toArray($roadPart));
  }

  private function getAllBagsWithPackages(): array
  {
    return $this->bagRepository->findAllHasLocationAndPackages() ?? [];
  }

  private function createRoadPart(Road $road, int $partNumber): RoadPart
  {
    $roadPart = new RoadPart();
    $road->addRoadPart($roadPart);
    $roadPart->setNumber($partNumber);
    $roadPart->setStagged(false);
    $this->entityManager->persist($roadPart);

    return $roadPart;
  }

  private function getRoadPart(Road $road): RoadPart
  {
    $roadPart = $this->roadPartRepository->findOneBy(
      ['road' => $road],
      ['number' => 'DESC']
    );

    if (!$roadPart) {
      $roadPart = $this->createRoadPart($road, 1);
    }

    if (count($roadPart->getBags()) > 6) {
      $incrementedNumber = $roadPart->getNumber() + 1;
      $roadPart = $this->createRoadPart($road, $incrementedNumber);
    }

    return $roadPart;
  }

  private function getOrCreateRoad(Bag $bag): Road
  {
    $postcode = $this->bagRepository->findBagPostcode($bag);

    $postcodeEntity = $this->postcodesRepository->findOneBy(['name' => $postcode]);
    $groupName = $postcodeEntity?->getGroupPostcodes()?->getName();

    $road = $this->roadRepository->findOneBy(['name' => $groupName]);

    if (!$road) {
      $staggings = $this->staggingRepository->findWithoutRoad();
      shuffle($staggings);
      $road = new Road();
      $road->setName($groupName);
      $road->setStagging($staggings[0]);
      $this->entityManager->persist($road);
    }

    return $road;
  }

  #[Route('/generateAllRoads', name: 'generate_all_roads', methods: ['POST'])]
  public function generateAllRoads(): Response
  {
    $bags = $this->getAllBagsWithPackages();

    foreach ($bags as $bag) {
      $road = $this->getOrCreateRoad($bag);

      $roadPart = $this->getRoadPart($road);
      $roadPart->addBag($bag);

      $this->entityManager->flush();
    }

    return $this->buildDashboardResponse(
      ['allRoadParts', 'impactedLocations'],
      ['impactedLocations' => $this->getImpactedLocationsFromBags($bags)]
    );
  }

  #[Route('/deleteAllRoads', name: 'delete_all_roads', methods: ['POST'])]
  public function deleteAllRoads(): Response
  {
    $allRoads = $this->roadRepository->findAll();
    $bagIds = [];

    foreach ($allRoads as $road) {
      foreach ($road->getRoadParts() as $roadPart) {
        foreach ($roadPart->getBags()->toArray() as $bag) {
          $bagIds[(string) $bag->getId()] = $bag->getId();
        }

        $this->resetPicking($roadPart);
        $this->entityManager->remove($roadPart);
      }

      $this->entityManager->remove($road);
    }

    $this->entityManager->flush();

    $this->entityManager->clear();

    $bags = $bagIds === []
      ? []
      : $this->bagRepository->findBy([
        'id' => array_values($bagIds),
      ]);

    $impactedLocations = $this->getImpactedLocationsFromBags($bags);

    return $this->buildDashboardResponse(
      ['allRoadParts', 'impactedLocations'],
      ['impactedLocations' => $impactedLocations]
    );
  }

  #[Route('/hardResetPicking', name: 'hard_reset_picking', methods: ['POST'])]
  public function hardResetPicking(): Response
  {
    $roadParts = $this->roadPartRepository->findAllWithUser();

    $impactedLocations = [];

    foreach ($roadParts as $roadPart) {
      $this->resetPicking($roadPart);

      $impactedLocations = array_merge(
        $impactedLocations,
        $this->getImpactedLocationsFromBags($roadPart->getBags()->toArray())
      );
    }

    $this->entityManager->flush();

    return $this->buildDashboardResponse(
      ['impactedRoadParts', 'impactedLocations'],
      [
        'impactedRoadParts' => $roadParts,
        'impactedLocations' => $impactedLocations
      ]
    );
  }

  private function setUserToRoadPart(RoadPart $roadPart): void
  {
    $roadPart->setUser($this->security->getUser());
    $this->entityManager->flush();
  }

  private function setCartToRoadPart(RoadPart $roadPart): void
  {
    $cart = $this->cartRepository->findOneWithoutRoadPart($roadPart->getRoad()->getStagging());

    $roadPart->startPicking($cart);

    $this->entityManager->flush();
  }

  private function pickingAllBags(RoadPart $roadPart): void
  {
    foreach ($roadPart->getBags() as $bag) {
      $bag->setPicked(true);
    }

    $this->entityManager->flush();
  }

  private function staggingCart(RoadPart $roadPart): void
  {
    $roadPart->finishPicking();

    $this->entityManager->flush();
  }

  #[Route('/automatingpicking', name: 'automating_picking', methods: ['POST'])]
  public function automatingPicking(): Response
  {
    $roadParts = $this->roadPartRepository->findAllWithNoUser();

    $impactedLocations = [];

    foreach ($roadParts as $roadPart) {
      $this->setUserToRoadPart($roadPart);
      $this->setCartToRoadPart($roadPart);
      $this->pickingAllBags($roadPart);
      $this->staggingCart($roadPart);

      $impactedLocations = array_merge(
        $impactedLocations,
        $this->getImpactedLocationsFromBags($roadPart->getBags()->toArray())
      );
    }

    return $this->buildDashboardResponse(
      ['impactedRoadParts', 'impactedLocations'],
      [
        'impactedRoadParts' => $roadParts,
        'impactedLocations' => $impactedLocations
      ]
    );
  }

  // Yard Vans

  // TESTING

  private function allRoads(): array
  {
    return $this->roadRepository->transformAllOrderedByName();
  }

  #[Route('/getAllRoads', name: 'get_all_roads', methods: ['GET'])]
  public function getAllRoads(): Response
  {
    return $this->json($this->allRoads());
  }

  #[Route('/getAllroadsWithoutDeliveryPerson', name: 'getAllroadsWithoutDeliveryPerson', methods: ['GET'])]
  public function getAllroadsWithoutDeliveryPerson(): Response
  {
    $roads = $this->roadRepository->findAllWithNoDeliveryPerson();

    return $this->json($this->roadRepository->transformSomeOrderedByName($roads));
  }

  #[Route('/assignDeliveryPersons', name: 'assign_delivery_persons', methods: ['POST'])]
  public function assignDeliveryPersons(): Response
  {
    $roads = $this->roadRepository->findAllWithNoDeliveryPerson();

    foreach ($roads as $road) {
      $deliveryPerson = $this->deliveryPersonRepository->findOneWithoutRoad();

      if ($deliveryPerson) {
        $road->setDeliveryPerson($deliveryPerson);
      }
      $this->entityManager->flush();
    }


    return $this->json($this->roadRepository->transformSomeOrderedByName($roads));

    /* return $this->buildDashboardResponse(
      ['impactedRoadParts'],
      [
        'impactedRoadParts' => $roadParts,
      ]
    ); */
  }
}
