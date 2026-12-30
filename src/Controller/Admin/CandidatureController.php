<?php

namespace App\Controller\Admin;

use App\Entity\Candidature;
use App\Repository\CandidatureRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/candidatures')]
#[IsGranted('ROLE_ADMIN')]
class CandidatureController extends AbstractController
{
    #[Route('/', name: 'admin_candidature_index', methods: ['GET'])]
    public function index(
        CandidatureRepository $candidatureRepository
    ): Response {
        return $this->render('admin/candidature/index.html.twig', [
            'candidatures' => $candidatureRepository->findBy(
                [],
                ['createdAt' => 'DESC']
            ),
        ]);
    }

    #[Route(
        '/{id}/statut',
        name: 'admin_candidature_statut',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function updateStatut(
        Candidature $candidature,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $statut = $request->request->get('statut');

        $statutsAutorises = [
            'en_attente',
            'acceptee',
            'refusee',
        ];

        if (!$this->isCsrfTokenValid(
            'statut' . $candidature->getId(),
            $request->request->get('_token')
        )) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_candidature_index');
        }

        if (!in_array($statut, $statutsAutorises, true)) {
            $this->addFlash('danger', 'Le statut sélectionné est invalide.');

            return $this->redirectToRoute('admin_candidature_index');
        }

        $candidature->setStatut($statut);
        $entityManager->flush();

        $this->addFlash('success', 'Statut de la candidature modifié avec succès.');

        return $this->redirectToRoute('admin_candidature_index');
    }

    #[Route(
        '/{id}/cv',
        name: 'admin_candidature_cv',
        methods: ['GET'],
        requirements: ['id' => '\d+']
    )]
    public function downloadCv(Candidature $candidature): BinaryFileResponse
    {
        $filename = $candidature->getCv();

        // Vérifier le format du nom du fichier.
        if (!preg_match('/^[a-f0-9]{32}\.pdf$/', $filename)) {
            throw $this->createNotFoundException('CV introuvable.');
        }

        $filePath = $this->getParameter('kernel.project_dir')
            . '/var/uploads/candidatures/'
            . $filename;

        if (!is_file($filePath)) {
            throw $this->createNotFoundException('Le fichier CV est introuvable.');
        }

        $response = new BinaryFileResponse($filePath);

        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            'CV-candidature-' . $candidature->getId() . '.pdf'
        );

        return $response;
    }
}
