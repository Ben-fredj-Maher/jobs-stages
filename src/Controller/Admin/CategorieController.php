<?php

namespace App\Controller\Admin;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/categories')]
#[IsGranted('ROLE_ADMIN')]
class CategorieController extends AbstractController
{
    #[Route('/', name: 'admin_categorie_index')]
    public function index(CategorieRepository $categorieRepository): Response
    {
        $categories = $categorieRepository->findAll();

        return $this->render('admin/categorie/index.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route('/new', name: 'admin_categorie_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $categorie = new Categorie();

        $form = $this->createForm(CategorieType::class, $categorie);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($categorie);
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie ajoutée avec succès.');

            return $this->redirectToRoute('admin_categorie_index');
        }

        return $this->render('admin/categorie/new.html.twig', [
            'form' => $form,
        ]);
    }

#[Route('/{id}/edit', name: 'admin_categorie_edit', requirements: ['id' => '\d+'])]
public function edit(
    Categorie $categorie,
    Request $request,
    EntityManagerInterface $entityManager
): Response {
    $form = $this->createForm(CategorieType::class, $categorie);

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $entityManager->flush();

        $this->addFlash('success', 'Catégorie modifiée avec succès.');

        return $this->redirectToRoute('admin_categorie_index');
    }

    return $this->render('admin/categorie/edit.html.twig', [
        'form' => $form,
        'categorie' => $categorie,
    ]);
}
#[Route('/{id}/delete', name: 'admin_categorie_delete', methods: ['POST'])]
public function delete(
    Categorie $categorie,
    Request $request,
    EntityManagerInterface $entityManager
): Response {
    if ($this->isCsrfTokenValid(
        'delete' . $categorie->getId(),
        $request->request->get('_token')
    )) {
        if (!$categorie->getOffres()->isEmpty()) {
            $this->addFlash(
                'danger',
                'Impossible de supprimer cette catégorie : elle est utilisée par des offres.'
            );
        } else {
            $entityManager->remove($categorie);
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie supprimée avec succès.');
        }
    }

    return $this->redirectToRoute('admin_categorie_index');
}

}
