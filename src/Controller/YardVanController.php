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
