<?php

namespace App\Controller\Admin;

use App\Entity\Entreprise;
use App\Form\EntrepriseType;
use App\Repository\EntrepriseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/entreprises')]
#[IsGranted('ROLE_ADMIN')]
class EntrepriseController extends AbstractController
{
    #[Route('/', name: 'admin_entreprise_index')]
    public function index(EntrepriseRepository $entrepriseRepository): Response
    {
        return $this->render('admin/entreprise/index.html.twig', [
            'entreprises' => $entrepriseRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_entreprise_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $entreprise = new Entreprise();

        $form = $this->createForm(EntrepriseType::class, $entreprise);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $logoFile = $form->get('logoFile')->getData();

            if ($logoFile instanceof UploadedFile) {
                $newFilename = $this->uploadLogo($logoFile, $slugger);

                if ($newFilename === null) {
                    $this->addFlash('danger', 'Erreur lors du téléchargement du logo.');

                    return $this->render('admin/entreprise/new.html.twig', [
                        'form' => $form,
                    ]);
                }

                $entreprise->setLogo($newFilename);
            }

            $entityManager->persist($entreprise);
            $entityManager->flush();

            $this->addFlash('success', 'Entreprise ajoutée avec succès.');

            return $this->redirectToRoute('admin_entreprise_index');
        }

        return $this->render('admin/entreprise/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_entreprise_edit', requirements: ['id' => '\d+'])]
    public function edit(
        Entreprise $entreprise,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $ancienLogo = $entreprise->getLogo();

        $form = $this->createForm(EntrepriseType::class, $entreprise);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $logoFile = $form->get('logoFile')->getData();

            if ($logoFile instanceof UploadedFile) {
                $nouveauLogo = $this->uploadLogo($logoFile, $slugger);

                if ($nouveauLogo === null) {
                    $this->addFlash('danger', 'Erreur lors du téléchargement du nouveau logo.');

                    return $this->render('admin/entreprise/edit.html.twig', [
                        'form' => $form,
                        'entreprise' => $entreprise,
                    ]);
                }

                $entreprise->setLogo($nouveauLogo);
            }

            $entityManager->flush();

            if ($logoFile instanceof UploadedFile && $ancienLogo) {
                $this->deleteLogoFile($ancienLogo);
            }

            $this->addFlash('success', 'Entreprise modifiée avec succès.');

            return $this->redirectToRoute('admin_entreprise_index');
        }

        return $this->render('admin/entreprise/edit.html.twig', [
            'form' => $form,
            'entreprise' => $entreprise,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_entreprise_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Entreprise $entreprise,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete' . $entreprise->getId(),
            $request->request->get('_token')
        )) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('admin_entreprise_index');
        }

        if (!$entreprise->getOffres()->isEmpty()) {
            $this->addFlash(
                'danger',
                'Impossible de supprimer cette entreprise : elle possède des offres.'
            );

            return $this->redirectToRoute('admin_entreprise_index');
        }

        $ancienLogo = $entreprise->getLogo();

        $entityManager->remove($entreprise);
        $entityManager->flush();

        if ($ancienLogo) {
            $this->deleteLogoFile($ancienLogo);
        }

        $this->addFlash('success', 'Entreprise supprimée avec succès.');

        return $this->redirectToRoute('admin_entreprise_index');
    }

    private function uploadLogo(
        UploadedFile $logoFile,
        SluggerInterface $slugger
    ): ?string {
        $originalFilename = pathinfo(
            $logoFile->getClientOriginalName(),
            PATHINFO_FILENAME
        );

        $safeFilename = $slugger->slug($originalFilename);

        $newFilename = $safeFilename . '-' . bin2hex(random_bytes(6))
            . '.' . $logoFile->guessExtension();

        try {
            $logoFile->move(
                $this->getParameter('kernel.project_dir') . '/public/uploads/entreprises',
                $newFilename
            );

            return $newFilename;
        } catch (FileException $exception) {
            return null;
        }
    }

    private function deleteLogoFile(string $filename): void
    {
        $logoPath = $this->getParameter('kernel.project_dir')
            . '/public/uploads/entreprises/' . basename($filename);

        if (is_file($logoPath)) {
            unlink($logoPath);
        }
    }
}
