<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class YardVanController extends AbstractController
{
    #[Route('/yard/van', name: 'app_yard_van')]
    public function index(): Response
    {
        return $this->render('yard_van/index.html.twig', [
            'controller_name' => 'YardVanController',
        ]);
    }
}

// Create routes to get all delivrey vans

// attendre que les routes soient crée
// pour chaque Road, attribuer un livreur qui prendra un van de la flotte de son employeur

// attendre que les routes soient staggés pour demander aux livreurs de sortir de leur véhicules

// controler les vans et les bloqués si il y a un problèmes
// -> gestion du grounding -> changer de van 

// mettre en place un chemin et un calcule du temps imparti, automatiser le scan des liveurs pour leur routes


