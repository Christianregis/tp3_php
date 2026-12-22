<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CoeurController extends AbstractController
{
    /**
     * Envoie un cœur du profil courant vers le profil $id (POST protégé par jeton CSRF).
     *
     * @param int $id Identifiant du profil destinataire
     * @param Request $request Requête HTTP contenant le jeton CSRF
     * @param ProfilRepository $repo Repository utilisé pour le profil courant et le destinataire
     * @param CoeurRepository $coeurRepo Repository utilisé pour détecter un cœur déjà envoyé ou un match
     * @param EntityManagerInterface $em Gestionnaire Doctrine utilisé pour enregistrer le cœur
     *
     * @return Response Redirection vers la fiche du destinataire (ou vers le choix du profil)
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException Si le jeton CSRF est invalide
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException Si le destinataire est absent ou inactif
     */
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $this->profilCourant($request, $repo);
        if (!$moi) {
            $this->addFlash('danger', 'Choisissez d\'abord un profil');

            return $this->redirectToRoute('demo_connexion');
        }

        $cible = $repo->find($id);
        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        if ($cible->getId() === $moi->getId()) {
            $this->addFlash('danger', 'Vous ne pouvez pas vous envoyer un cœur à vous-même.');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        if ($coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible])) {
            $this->addFlash('danger', 'Vous avez déjà envoyé un cœur à ' . $cible->getPseudo() . '.');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        $coeur = new Coeur();
        $coeur->setEmetteur($moi);
        $coeur->setDestinataire($cible);
        $em->persist($coeur);
        $em->flush();

        if ($coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $moi])) {
            $this->addFlash('success', 'C\'est un match avec ' . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Cœur envoyé à ' . $cible->getPseudo() . '.');
        }

        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    /**
     * Affiche les matchs, les cœurs envoyés et les cœurs reçus du profil courant.
     *
     * @param Request $request Requête HTTP donnant accès à la session
     * @param ProfilRepository $repo Repository utilisé pour retrouver le profil courant
     * @param CoeurRepository $coeurRepo Repository utilisé pour lister les cœurs
     *
     * @return Response La page « Mes cœurs », ou une redirection vers le choix du profil
     */
    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $moi = $this->profilCourant($request, $repo);
        if (!$moi) {
            $this->addFlash('danger', 'Choisissez d\'abord un profil');

            return $this->redirectToRoute('demo_connexion');
        }

        $matchs = $coeurRepo->findMatchs($moi);
        $profilMatchsResults = [];
        foreach ($matchs as $match) {
            if ($match->getDestinataire() == $moi) {
                $profilMatchsResults[] = $match->getEmetteur();
            } else {
                $profilMatchsResults[] = $match->getDestinataire();
            }
        }
        return $this->render('coeur/mes_coeurs.html.twig', [
            'matchs' => $profilMatchsResults,
            'envoyes' => $coeurRepo->findBy(['emetteur' => $moi], ['dateEnvoi' => 'DESC']),
            'recus' => $coeurRepo->findBy(['destinataire' => $moi], ['dateEnvoi' => 'DESC']),
        ]);
    }

    /**
     * Retire un cœur envoyé par le profil courant (POST protégé par jeton CSRF).
     *
     * @param int $id Identifiant du cœur à retirer
     * @param Request $request Requête HTTP contenant le jeton CSRF
     * @param ProfilRepository $repo Repository utilisé pour retrouver le profil courant
     * @param CoeurRepository $coeurRepo Repository utilisé pour charger le cœur
     * @param EntityManagerInterface $em Gestionnaire Doctrine utilisé pour supprimer le cœur
     *
     * @return Response Redirection vers la page « Mes cœurs »
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException Si le jeton est invalide ou si le cœur n'a pas été envoyé par le profil courant
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException Si le cœur n'existe pas
     */
    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('coeur_retirer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $this->profilCourant($request, $repo);
        if (!$moi) {
            $this->addFlash('danger', 'Choisissez d\'abord un profil');

            return $this->redirectToRoute('demo_connexion');
        }

        $coeur = $coeurRepo->find($id);
        if (!$coeur) {
            throw $this->createNotFoundException('Cœur introuvable');
        }
        if ($coeur->getEmetteur()->getId() !== $moi->getId()) {
            throw $this->createAccessDeniedException('Ce cœur n\'a pas été envoyé par votre profil.');
        }

        $em->remove($coeur);
        $em->flush();
        $this->addFlash('success', 'Cœur retiré.');

        return $this->redirectToRoute('coeur_mes_coeurs');
    }

    /**
     * Retrouve le profil courant à partir de l'identifiant conservé en session.
     *
     * @param Request $request Requête HTTP donnant accès à la session
     * @param ProfilRepository $repo Repository utilisé pour relire le profil en base
     *
     * @return Profil|null Le profil courant s'il existe et reste actif, sinon null
     */
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }
}
