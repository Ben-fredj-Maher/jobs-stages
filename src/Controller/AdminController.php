<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\CandidatureRepository;
use App\Repository\OffreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin')]
    public function index(
        OffreRepository $offreRepository,
        CandidatureRepository $candidatureRepository,
        CategorieRepository $categorieRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Statistiques générales des offres
        $totalOffres = $offreRepository->count([]);
        $offresActives = $offreRepository->count(['active' => true]);
        $offresInactives = $offreRepository->count(['active' => false]);

        // Répartition des offres par type
        $offresParType = $offreRepository->createQueryBuilder('o')
            ->select('o.type AS type, COUNT(o.id) AS total')
            ->groupBy('o.type')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();

        // Répartition des offres par catégorie
        $offresParCategorie = $offreRepository->createQueryBuilder('o')
            ->select('c.nom AS categorie, COUNT(o.id) AS total')
            ->join('o.categorie', 'c')
            ->groupBy('c.id, c.nom')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();

        // Statistiques générales des candidatures
        $totalCandidatures = $candidatureRepository->count([]);
        $candidaturesEnAttente = $candidatureRepository->count([
            'statut' => 'en_attente'
        ]);
        $candidaturesAcceptees = $candidatureRepository->count([
            'statut' => 'acceptee'
        ]);
        $candidaturesRefusees = $candidatureRepository->count([
            'statut' => 'refusee'
        ]);

        // Répartition des candidatures par statut
        $candidaturesParStatut = $candidatureRepository->createQueryBuilder('c')
            ->select('c.statut AS statut, COUNT(c.id) AS total')
            ->groupBy('c.statut')
            ->getQuery()
            ->getArrayResult();

        // Nombre total d'entreprises et de catégories
        $totalEntreprises = $entityManager->getRepository(\App\Entity\Entreprise::class)->count([]);
        $totalCategories = $categorieRepository->count([]);

        return $this->render('admin/index.html.twig', [
            'totalOffres' => $totalOffres,
            'offresActives' => $offresActives,
            'offresInactives' => $offresInactives,
            'offresParType' => $offresParType,
            'offresParCategorie' => $offresParCategorie,

            'totalCandidatures' => $totalCandidatures,
            'candidaturesEnAttente' => $candidaturesEnAttente,
            'candidaturesAcceptees' => $candidaturesAcceptees,
            'candidaturesRefusees' => $candidaturesRefusees,
            'candidaturesParStatut' => $candidaturesParStatut,

            'totalEntreprises' => $totalEntreprises,
            'totalCategories' => $totalCategories,
        ]);
    }
}
