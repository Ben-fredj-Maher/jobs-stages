<?php

namespace App\Controller\Admin;

use App\Entity\Offre;
use App\Form\OffreType;
use App\Repository\OffreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/offres')]
#[IsGranted('ROLE_ADMIN')]
class OffreController extends AbstractController
{
    #[Route('/', name: 'admin_offre_index', methods: ['GET'])]
    public function index(OffreRepository $offreRepository): Response
    {
        return $this->render('admin/offre/index.html.twig', [
            'offres' => $offreRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'admin_offre_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $offre = new Offre();

        $form = $this->createForm(OffreType::class, $offre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offre->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($offre);
            $entityManager->flush();

            $this->addFlash('success', 'Offre ajoutée avec succès.');

            return $this->redirectToRoute('admin_offre_index');
        }

        return $this->render('admin/offre/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_offre_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(
        Offre $offre,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $this->createForm(OffreType::class, $offre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Offre modifiée avec succès.');

            return $this->redirectToRoute('admin_offre_index');
        }

        return $this->render('admin/offre/edit.html.twig', [
            'form' => $form,
            'offre' => $offre,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_offre_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Offre $offre,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete' . $offre->getId(),
            $request->request->get('_token')
        )) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_offre_index');
        }

        if (!$offre->getCandidatures()->isEmpty()) {
            $this->addFlash(
                'danger',
                'Impossible de supprimer cette offre : elle possède des candidatures.'
            );

            return $this->redirectToRoute('admin_offre_index');
        }

        if (!$offre->getFavoris()->isEmpty()) {
            $this->addFlash(
                'danger',
                'Impossible de supprimer cette offre : elle figure dans des favoris.'
            );

            return $this->redirectToRoute('admin_offre_index');
        }

        $entityManager->remove($offre);
        $entityManager->flush();

        $this->addFlash('success', 'Offre supprimée avec succès.');

        return $this->redirectToRoute('admin_offre_index');
    }
}
