<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ProfilController extends AbstractController
{
    /**
     * Affiche la liste des profils actifs avec les filtres optionnels de ville et de pseudo.
     *
     * @param Request $request Requête HTTP contenant les paramètres de recherche
     * @param ProfilRepository $repo Repository utilisé pour rechercher les profils
     *
     * @return Response Réponse contenant la page de liste des profils
     */
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        $ville = trim((string) $request->query->get('ville', ''));
        $pseudo = trim((string) $request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }

    /**
     * Affiche la fiche détaillée d'un profil existant.
     *
     * @param ProfilRepository $repo Repository utilisé pour récupérer le profil
     * @param int $id Identifiant du profil recherché
     *
     * @return Response Réponse contenant la page détaillée du profil
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException Si le profil n'existe pas
     */
    #[Route('/profils/{id<\d+>}', methods: ['GET'], name: 'profil_show')]
    public function show(ProfilRepository $repo, int $id, CoeurRepository $coeurRepo, Request $request): Response
    {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable.');
        }
        $session = $request->getSession();
        $profilCourantId = $session->get('profil_id');
        if ($profilCourantId) {
            $profilCourant = $repo->find($profilCourantId);
            $envoye = $coeurRepo->findOneBy([
                'emetteur' => $profilCourant,
                'destinataire' => $profil,
            ]) !== null;
            $recu = $coeurRepo->findOneBy([
                'emetteur' => $profil,
                'destinataire' => $profilCourant,
            ]) !== null;

            return $this->render('profil/show.html.twig', [
                'profil' => $profil,
                'envoye' => $envoye,
                'recu' => $recu,
                'match' => $envoye && $recu,
            ]);
        }
        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
            'envoye'=> false,
            'recu' => false
        ]);
    }

    /**
     * Affiche le formulaire de création d'un profil puis traite sa soumission.
     *
     * @param Request $request Requête HTTP contenant les données du formulaire
     * @param ProfilRepository $repo Repository utilisé pour valider les informations du profil
     * @param EntityManagerInterface $em Gestionnaire Doctrine utilisé pour enregistrer le profil
     *
     * @return Response Formulaire de création ou redirection vers la fiche du profil créé
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException Si le jeton CSRF est invalide
     */
    #[Route('/profils/nouveau', methods: ['GET', 'POST'], name: 'profil_nouveau')]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $valeurs = [];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_nouveau', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $valeurs = $this->lireValeurs($request);
            $erreurs = $this->valider($valeurs, $repo);

            if (!$erreurs) {
                $profil = new Profil();
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance(\DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']));
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->persist($profil);
                $em->flush();

                $this->addFlash('success', 'Profil créé avec succès.');

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Nouveau profil',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_nouveau',
            'parametres' => [],
            'token_id' => 'profil_nouveau',
        ]);
    }

    /**
     * Affiche le formulaire de modification d'un profil puis met à jour ses données.
     *
     * @param int $id Identifiant du profil à modifier
     * @param Request $request Requête HTTP contenant les données du formulaire
     * @param ProfilRepository $repo Repository utilisé pour récupérer et valider le profil
     * @param EntityManagerInterface $em Gestionnaire Doctrine utilisé pour enregistrer les modifications
     *
     * @return Response Formulaire de modification ou redirection vers la fiche du profil modifié
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException Si le profil n'existe pas
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException Si le jeton CSRF est invalide
     */
    #[Route('/profils/{id<\d+>}/modifier', methods: ['GET', 'POST'], name: 'profil_modifier')]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        $valeurs = [
            'pseudo' => $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
            'ville' => $profil->getVille(),
            'description' => $profil->getDescription(),
        ];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_modifier_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $valeurs = $this->lireValeurs($request);
            $erreurs = $this->valider($valeurs, $repo, $profil);

            if (!$erreurs) {
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance(\DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']));
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                // Pas de persist() : l'objet est déjà suivi par Doctrine, flush() suffit.
                $em->flush();

                $this->addFlash('success', 'Profil modifié avec succès.');

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Modifier le profil',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'action' => 'profil_modifier',
            'parametres' => ['id' => $id],
            'token_id' => 'profil_modifier_' . $id,
        ]);
    }

    /**
     * Recherche les profils inscrits à l'instant puis affiche le résultat avec dd().
     *
     * @param EntityManagerInterface $em Gestionnaire Doctrine utilisé pour accéder aux profils
     *
     * @return void
     */
    #[Route('/profils/test', name: 'profils_test', methods: ['GET'])]
    public function test(EntityManagerInterface $em)
    {
        $profils = $em->getRepository(Profil::class)->findByDateInscription(new \DateTimeImmutable());
        dd($profils);
    }

    /**
     * Lit les quatre champs du formulaire et nettoie leurs valeurs avec trim().
     *
     * @param Request $request Requête HTTP contenant les données POST
     *
     * @return array<string, string> Valeurs nettoyées du pseudo, de la date de naissance, de la ville et de la description
     */
    private function lireValeurs(Request $request): array
    {
        return [
            'pseudo' => trim((string) $request->request->get('pseudo', '')),
            'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
            'ville' => trim((string) $request->request->get('ville', '')),
            'description' => trim((string) $request->request->get('description', '')),
        ];
    }

    /**
     * Valide les données du formulaire avant la création ou la modification d'un profil.
     *
     * @param array<string, string> $valeurs Valeurs saisies dans le formulaire
     * @param ProfilRepository $repo Repository utilisé pour vérifier l'unicité du pseudo
     * @param Profil|null $profilCourant Profil modifié, afin d'autoriser son propre pseudo
     *
     * @return array<int, string> Liste des messages d'erreur, vide si les données sont valides
     */
    private function valider(array $valeurs, ProfilRepository $repo, ?Profil $profilCourant = null): array
    {
        $erreurs = [];

        if ($valeurs['pseudo'] === '') {
            $erreurs[] = 'Le pseudo est obligatoire.';
        } elseif (mb_strlen($valeurs['pseudo']) > 50) {
            $erreurs[] = 'Le pseudo ne doit pas dépasser 50 caractères.';
        } else {
            $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);
            if ($existant !== null && $existant->getId() !== $profilCourant?->getId()) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }
        }

        if ($valeurs['ville'] === '') {
            $erreurs[] = 'La ville est obligatoire.';
        } elseif (mb_strlen($valeurs['ville']) > 100) {
            $erreurs[] = 'La ville ne doit pas dépasser 100 caractères.';
        }

        if ($valeurs['description'] === '') {
            $erreurs[] = 'La présentation est obligatoire.';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
        if ($date === false || $date->format('Y-m-d') !== $valeurs['dateNaissance']) {
            $erreurs[] = 'La date de naissance est invalide.';
        } else {
            $aujourdhui = new \DateTimeImmutable('today');
            if ($date > $aujourdhui) {
                $erreurs[] = 'La date de naissance ne peut pas être dans le futur.';
            } elseif ($date > $aujourdhui->modify('-18 years')) {
                $erreurs[] = 'Le profil doit appartenir à une personne âgée d\'au moins 18 ans.';
            }
        }

        return $erreurs;
    }
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;
        return ($profil && $profil->isActif()) ? $profil : null;
    }


    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo)
    {

        $profilCourant = $this->profilCourant($request, $repo);
        if (!$profilCourant) {
            $this->addFlash('danger', 'Choisissez d\'abord un profil actif.');
            return $this->redirectToRoute('demo_connexion');
        }

        $ville  = trim((string) $request->query->get('ville', ''));
        $ageMin = $request->query->get('ageMin', null);
        $ageMax = $request->query->get('ageMax', null);

        if (ctype_digit((string)$ageMin)) {
            $ageMin = (int)$ageMin;
        } else {
            $ageMin = null;
        }

        if (ctype_digit((string)$ageMax)) {
            $ageMax = (int)$ageMax;
        } else {
            $ageMax = null;
        }

        if ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
            $this->addFlash('danger', 'L\'âge minimum ne peut pas être supérieur à l\'âge maximum.');
            return $this->redirectToRoute('profil_decouvrir');
        }

        $exclus = [$profilCourant->getId()];
        foreach ($coeurRepo->findBy(['emetteur' => $profilCourant]) as $coeur) {
            $exclus[] = $coeur->getDestinataire()->getId();
        }

        $profilsADecouvrir = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);

        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $profilsADecouvrir,
            'ville' => $ville,
            'ageMin' => $ageMin,
            'ageMax' => $ageMax,
        ]);
    }
}
