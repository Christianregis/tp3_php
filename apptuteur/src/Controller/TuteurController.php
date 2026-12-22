<?php

namespace App\Controller;

use Symfony\Component\Routing\Annotation\Route;
use App\Service\TuteurProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


final class CoeurController extends AbstractController
{
    private const COLONNES_TRIABLES = ['nom', 'entreprise', 'etudiants'];

    /** Liste des tuteurs en tableau ou en cartes, triable sur une liste blanche de colonnes. */
    #[Route('/tuteurs', name: 'tuteur_index', methods: ['GET'])]
    public function index(TuteurProvider $provider, Request $request): Response
    {
        $tuteurs = $provider->findAll();

        $sort = (string) $request->query->get('sort', '');
        if (!in_array($sort, self::COLONNES_TRIABLES, true)) {
            $sort = '';
        }
        $dir = $request->query->get('dir') === 'desc' ? 'desc' : 'asc';

        if ($sort !== '') {
            usort($tuteurs, function (array $a, array $b) use ($sort, $dir): int {
                if ($sort === 'etudiants') {
                    $resultat = count($a['etudiants']) <=> count($b['etudiants']);
                } else {
                    $resultat = strcasecmp($a[$sort], $b[$sort]);
                }

                return $dir === 'desc' ? -$resultat : $resultat;
            });
        }

        return $this->render('tuteur/index.html.twig', [
            'tuteurs' => $tuteurs,
            'sort' => $sort,
            'dir' => $dir,
            'vue' => in_array($request->query->get('vue'), ['cartes', 'carte'], true) ? 'cartes' : 'tableau',
            'competences' => FormController::COMPETENCES,
        ]);
    }
    
    /** Fiche d'un tuteur ; erreur 404 si l'identifiant n'existe pas. */
    #[Route('/tuteurs/{id<\d+>}', name: 'tuteur_show', methods: ['GET'])]
    public function show(int $id, TuteurProvider $provider): Response
    {
        $tuteur = $provider->find($id);
        if ($tuteur === null) {
            throw $this->createNotFoundException('Tuteur introuvable');
        }

        return $this->render('tuteur/show.html.twig', [
            'tuteur' => $tuteur,
            'competences' => FormController::COMPETENCES,
        ]);
    }

    /** Liste à plat de tous les étudiants avec leur tuteur et leur sujet. */
    #[Route('/etudiants', name: 'etudiant_index', methods: ['GET'])]
    public function etudiants(TuteurProvider $provider): Response
    {
        $etudiants = [];
        foreach ($provider->findAll() as $tuteur) {
            foreach ($tuteur['etudiants'] as $etudiant) {
                $etudiants[] = [
                    'nom' => $etudiant['prenom'] . ' ' . $etudiant['nom'],
                    'sujet' => $etudiant['sujet'],
                    'tuteur' => $tuteur['prenom'] . ' ' . $tuteur['nom'],
                    'id_tuteur' => $tuteur['id'],
                    'entreprise' => $tuteur['entreprise'],
                ];
            }
        }

        return $this->render('tuteur/etudiants.html.twig', [
            'etudiants' => $etudiants,
        ]);
    }
}
