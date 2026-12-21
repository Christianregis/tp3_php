<?php

namespace App\Controller;

use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StatistiqueController extends AbstractController
{
    #[Route('/statistique', name: 'stats_index', methods: ['GET'])]
    public function stats_index(ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        $countProfilsActif = $profilRepo->count(['actif' => true]);
        $countCoeurs = $coeurRepo->count();

        $countProfilsParVille = $profilRepo->compterParVille();
        $lesPlusAimes = $coeurRepo->lesPlusAimes();

        return $this->render('statistique/index.html.twig', [
            'countProfilsActif' => $countProfilsActif,
            'countCoeurs' => $countCoeurs,
            'countProfilsParVille' => $countProfilsParVille,
            'lesPlusAimes' => $lesPlusAimes
        ]);
    }
}
