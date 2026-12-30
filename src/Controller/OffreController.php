<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\CategorieRepository;
use App\Repository\FavoriRepository;
use App\Repository\OffreRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/offres')]
class OffreController extends AbstractController
{
    // Liste des offres avec recherche, filtres et pagination
    #[Route('/', name: 'app_offre_index', methods: ['GET'])]
    public function index(
        Request $request,
        OffreRepository $offreRepository,
        CategorieRepository $categorieRepository
    ): Response {

        // 1. Récupérer les paramètres de recherche et de filtrage
        $search = trim($request->query->get('q', ''));
        $type = $request->query->get('type', '');
        $ville = $request->query->get('ville', '');
        $categorieId = $request->query->get('categorie', '');

        // 2. Récupérer le numéro de page
        $page = max(1, $request->query->getInt('page', 1));

        // Nombre d'offres affichées par page
        $limit = 6;

        // 3. Construire la requête principale
        $queryBuilder = $offreRepository->createQueryBuilder('o')
            ->leftJoin('o.entreprise', 'e')
            ->leftJoin('o.categorie', 'c')
            ->addSelect('e', 'c')
            ->andWhere('o.active = :active')
            ->setParameter('active', true)
            ->orderBy('o.createdAt', 'DESC');

        // 4. Recherche par mot-clé
        if ($search !== '') {
            $queryBuilder
                ->andWhere(
                    'o.titre LIKE :search
                    OR o.description LIKE :search
                    OR o.ville LIKE :search
                    OR o.type LIKE :search
                    OR e.nom LIKE :search
                    OR c.nom LIKE :search'
                )
                ->setParameter('search', '%' . $search . '%');
        }

        // 5. Filtre par type d'offre
        $typesDisponibles = [
            'Stage',
            'CDI',
            'CDD',
            'Alternance',
        ];

        if (in_array($type, $typesDisponibles, true)) {
            $queryBuilder
                ->andWhere('o.type = :type')
                ->setParameter('type', $type);
        } else {
            $type = '';
        }

        // 6. Filtre par ville
        if ($ville !== '') {
            $queryBuilder
                ->andWhere('o.ville = :ville')
                ->setParameter('ville', $ville);
        }

        // 7. Filtre par catégorie
        if ($categorieId !== '' && ctype_digit((string) $categorieId)) {
            $queryBuilder
                ->andWhere('c.id = :categorieId')
                ->setParameter('categorieId', (int) $categorieId);
        } else {
            $categorieId = '';
        }

        // 8. Récupérer les offres avec pagination
        $query = $queryBuilder->getQuery();

        $paginator = new Paginator($query, true);

        $totalOffres = count($paginator);

        $totalPages = max(1, (int) ceil($totalOffres / $limit));

        // Si le numéro demandé dépasse la dernière page
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $query
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        $offres = $paginator->getIterator()->getArrayCopy();

        // 9. Récupérer les villes disponibles
        $villes = $offreRepository->createQueryBuilder('o')
            ->select('DISTINCT o.ville')
            ->where('o.active = :active')
            ->setParameter('active', true)
            ->andWhere('o.ville IS NOT NULL')
            ->andWhere('o.ville != :empty')
            ->setParameter('empty', '')
            ->orderBy('o.ville', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();

        // 10. Récupérer les catégories
        $categories = $categorieRepository->findBy(
            [],
            ['nom' => 'ASC']
        );

        // 11. Envoyer les données au template
        return $this->render('offre/index.html.twig', [
            'offres' => $offres,
            'search' => $search,
            'type' => $type,
            'ville' => $ville,
            'categorie' => $categorieId,
            'typesDisponibles' => $typesDisponibles,
            'villes' => $villes,
            'categories' => $categories,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalOffres' => $totalOffres,
        ]);
    }

    // Détails d'une offre
    #[Route(
        '/{id}',
        name: 'app_offre_show',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function show(
        int $id,
        OffreRepository $offreRepository,
        FavoriRepository $favoriRepository
    ): Response {

        $offre = $offreRepository->findOneBy([
            'id' => $id,
            'active' => true,
        ]);

        if (!$offre) {
            throw $this->createNotFoundException(
                'Cette offre est introuvable ou n’est plus disponible.'
            );
        }

        $favori = null;
        $user = $this->getUser();

        // Vérifier si l'offre est déjà dans les favoris du client
        if ($user instanceof User) {
            $favori = $favoriRepository->findOneBy([
                'user' => $user,
                'offre' => $offre,
            ]);
        }

        return $this->render('offre/show.html.twig', [
            'offre' => $offre,
            'favori' => $favori,
        ]);
    }
}
