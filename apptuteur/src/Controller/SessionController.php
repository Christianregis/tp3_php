<?php

namespace App\Controller;

use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SessionController extends AbstractController
{
    /**
     * Affiche la page permettant de choisir un profil actif.
     *
     * @param ProfilRepository $profilRepository Repository utilisé pour récupérer les profils actifs
     *
     * @return Response La page de connexion de démonstration
     */
    #[Route('/demo/connexion', name: 'demo_connexion', methods: ['GET'])]
    public function demo_connexion(ProfilRepository $profilRepository): Response
    {
        $profils = $profilRepository->findBy(['actif' => true]);

        return $this->render('/demo/connexion.html.twig', [
            'profils' => $profils,
        ]);
    }


    /**
     * Sélectionne un profil actif et l'enregistre dans la session.
     *
     * @param int $id Identifiant du profil à sélectionner
     * @param Request $request Requête HTTP contenant le jeton CSRF
     * @param ProfilRepository $repo Repository utilisé pour rechercher le profil
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException Si le jeton CSRF est invalide
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException Si le profil est introuvable ou inactif
     *
     * @return Response Redirection vers la liste des profils
     */
    #[Route('/demo/connexion/{id<\d+>}', name: 'demo_choisir', methods: ['POST'])]
    public function choisir(int $id, Request $request, ProfilRepository $repo): Response
    {
        if (!$this->isCsrfTokenValid('demo_choisir', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $profil = $repo->find($id);
        if (!$profil || !$profil->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }
        $session = $request->getSession();
        $session->set('profil_id', $profil->getId());
        $session->set('profil_pseudo', $profil->getPseudo());
        $this->addFlash('success', 'Vous naviguez en tant que ' . $profil->getPseudo() . '.');
        return $this->redirectToRoute('profil_index');
    }

    /**
     * Déconnecte le profil actuellement enregistré en démonstration.
     *
     * @param Request $request Requête HTTP donnant accès à la session
     *
     * @return Response Redirection vers la liste des profils
     */
    #[Route('/demo/deconnexion', name: 'demo_deconnexion', methods: ['POST'])]
    public function deconnexion(Request $request): Response
    {
        $session = $request->getSession();
        $session->remove('profil_pseudo');
        $session->remove('profil_id');
        return $this->redirectToRoute('profil_index');
    }
}
