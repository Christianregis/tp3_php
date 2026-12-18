<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ProfilController extends AbstractController
{
    // Liste des profils actifs, filtrée par ville et/ou pseudo (formulaire GET de recherche).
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

    // Fiche d'un profil : erreur 404 si l'identifiant n'existe pas.
    #[Route('/profils/{id<\d+>}', methods: ['GET'], name: 'profil_show')]
    public function show(ProfilRepository $repo, int $id): Response
    {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable.');
        }

        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
        ]);
    }

    // Création d'un profil : affiche le formulaire (GET) puis traite la soumission (POST).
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

    // Modification d'un profil existant : même formulaire, objet chargé puis mis à jour avec ses setters.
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

    // Route de test (ancienne) : affiche les profils inscrits à l'instant avec dd().
    #[Route('/profils/test', name: 'profils_test', methods: ['GET'])]
    public function test(EntityManagerInterface $em){
        $profils = $em->getRepository(Profil::class)->findByDateInscription(new \DateTimeImmutable());
        dd($profils);
    }

    // Récupère les quatre champs du formulaire dans la requête POST, nettoyés avec trim().
    private function lireValeurs(Request $request): array
    {
        return [
            'pseudo' => trim((string) $request->request->get('pseudo', '')),
            'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
            'ville' => trim((string) $request->request->get('ville', '')),
            'description' => trim((string) $request->request->get('description', '')),
        ];
    }

    // Valide les saisies côté serveur et renvoie la liste des messages d'erreur (vide si tout est correct).
    // $profilCourant sert à la modification : il peut garder son propre pseudo.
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
}
