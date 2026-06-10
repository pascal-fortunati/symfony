<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    /**
     * Redirige les utilisateurs vers le tableau de bord approprié
     * - Les administrateurs sont redirigés vers le tableau de bord admin
     * - Les utilisateurs réguliers sont redirigés vers le tableau de bord utilisateur
     */
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin');
        }

        return $this->redirectToRoute('app_user');
    }
}
