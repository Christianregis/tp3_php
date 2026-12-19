<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CoeurController extends AbstractController
{
    #[Route('/profils/{id<\d+>}/coeur', methods: ['POST'], name: 'coeur_envoyer')]
    public function envoyer(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo, EntityManagerInterface $entityManager)
    {
        if (!$this->isCsrfTokenValid('coeur_envoyer' . "_" . $id, $request->request->get('_token'))) {
            $this->addFlash('danger', 'Le token CSRF est invalide.');
            return $this->redirectToRoute('demo_connexion');
        }

        $profilId = $request->getSession()->get('profil_id');
        if ($profilId === null) {
            $this->addFlash('danger', "Choisissez d'abord un profil");
            return $this->redirectToRoute('demo_connexion');
        }

        $emetteur = $repo->find($profilId);
        if ($emetteur === null) {
            $this->addFlash('danger', 'Chosissez d\'abord un profil');
            return $this->redirectToRoute('demo_connexion');
        }

        $destinataire = $repo->find($id);
        if ($destinataire === null || !$destinataire->isActif()) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        if ($destinataire->getId() === $emetteur->getId()) {
            $this->addFlash('danger', 'Vous ne pouvez pas envoyer un coeur à vous-même.');
            return $this->redirectToRoute('demo_connexion');
        }

        $coeurExistant = $coeurRepo->findOneBy([
            'emetteur' => $emetteur,
            'destinataire' => $destinataire,
        ]);
        if ($coeurExistant !== null) {
            $this->addFlash('danger', 'Vous avez déjà envoyé un coeur à ce profil.');
            return $this->redirectToRoute('demo_connexion');
        }

        $coeur = new Coeur();
        $coeur->setEmetteur($emetteur);
        $coeur->setDestinataire($destinataire);
        $coeur->setDateEnvoi(new \DateTimeImmutable());
        $entityManager->persist($coeur);
        $entityManager->flush();

        $coeurInverse = $coeurRepo->findOneBy([
            'emetteur' => $destinataire,
            'destinataire' => $emetteur,
        ]);

        if ($coeurInverse !== null) {
            $this->addFlash('success', "C'est un match avec " . $destinataire->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Coeur envoyé');
        }

        return $this->redirectToRoute('profil_show', ['id' => $destinataire->getId()]);
    }

    #[Route('/mes-cours', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, CoeurRepository $coeurRepo, ProfilRepository $profilRepo)
    {
        $session = $request->getSession();
        $currentProfilId = $session->get('profil_id');
        if (!$currentProfilId) {
            return $this->redirectToRoute('demo_deconnexion');
        }
        $currentProfil = $profilRepo->find($currentProfilId);
        $sendedCoeurs = $coeurRepo->findBy(
            ['emetteur' => $currentProfil],
            ['dateEnvoi' => 'DESC']
        );

        $receivedCoeurs = $coeurRepo->findBy(
            ['destinataire' => $currentProfil],
            ['dateEnvoi' => 'DESC']
        );

        $matchs = $coeurRepo->findMatchs($currentProfil);

        return $this->render('coeur/mes_coeurs.html.twig', [
            'envoyes' => $sendedCoeurs,
            'recus' => $receivedCoeurs,
            'matchs' => $matchs,
        ]);
    }

    #[route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(int $id, CoeurRepository $repo, Request $request, EntityManagerInterface $em)
    {
        if (!$this->isCsrfTokenValid('coeur_retirer' . $id, $request->request->get('_token'))) {
            $this->addFlash('danger', "Jeton CSRF invalide !");
            return $this->redirectToRoute('demo_connexion');
        }

        $coeur = $repo->find($id);
        if (!$coeur) {
            throw $this->createNotFoundException("Coeur introuvable !");
        } elseif ($coeur->getEmetteur()->getId() !== $request->getSession()->get('profil_id')) {
            throw $this->createAccessDeniedException('Acces refuse !');
        } else {
            $em->remove($coeur);
            $em->flush();
            $this->addFlash('success', "Coeur supprime !");
            return $this->redirectToRoute('coeur_mes_coeurs');
        }
    }
}
