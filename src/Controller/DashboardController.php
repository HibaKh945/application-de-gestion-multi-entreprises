<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    #[IsGranted('ROLE_USER')] // Assurez-vous que seul un utilisateur connecté peut y accéder
    public function index(): Response
    {
        // Vous pouvez passer des données au template ici, par exemple :
        // $user = $this->getUser();
        // $company = $user->getCompany(); // Si l'utilisateur est lié à une entreprise

        return $this->render('dashboard/index.html.twig', [
            'controller_name' => 'DashboardController',
            // 'user' => $user,
            // 'company' => $company,
        ]);
    }
}
