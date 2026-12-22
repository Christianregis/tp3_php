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
}