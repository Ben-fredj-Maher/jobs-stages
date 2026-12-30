<?php

namespace App\Controller;

use App\Entity\Candidature;
use App\Entity\Offre;
use App\Entity\User;
use App\Form\CandidatureType;
use App\Repository\CandidatureRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/candidatures')]
#[IsGranted('ROLE_USER')]
class CandidatureController extends AbstractController
{
    #[Route('/', name: 'app_candidature_index', methods: ['GET'])]
    public function index(CandidatureRepository $candidatureRepository): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $candidatures = $candidatureRepository->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );

        return $this->render('candidature/index.html.twig', [
            'candidatures' => $candidatures,
        ]);
    }

    #[Route(
        '/offre/{id}/postuler',
        name: 'app_candidature_new',
        methods: ['GET', 'POST'],
        requirements: ['id' => '\d+']
    )]
    public function new(
        Offre $offre,
        Request $request,
        CandidatureRepository $candidatureRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$offre->isActive()) {
            throw $this->createNotFoundException(
                'Cette offre n’est plus disponible.'
            );
        }

        if ($offre->getDateLimite() < new \DateTime('today')) {
            $this->addFlash(
                'danger',
                'La date limite de candidature est dépassée.'
            );

            return $this->redirectToRoute('app_offre_show', [
                'id' => $offre->getId()
            ]);
        }

        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $candidatureExistante = $candidatureRepository->findOneBy([
            'user' => $user,
            'offre' => $offre,
        ]);

        if ($candidatureExistante) {
            $this->addFlash(
                'warning',
                'Vous avez déjà postulé à cette offre.'
            );

            return $this->redirectToRoute('app_offre_show', [
                'id' => $offre->getId()
            ]);
        }

        $candidature = new Candidature();

        $form = $this->createForm(CandidatureType::class, $candidature);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cvFile')->getData();

            if (!$cvFile) {
                $this->addFlash('danger', 'Veuillez sélectionner votre CV.');

                return $this->redirectToRoute('app_candidature_new', [
                    'id' => $offre->getId()
                ]);
            }

            $uploadDirectory = $this->getParameter('kernel.project_dir')
                . '/var/uploads/candidatures';

            if (!is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0750, true);
            }

            $newFilename = bin2hex(random_bytes(16)) . '.pdf';

            $cvFile->move($uploadDirectory, $newFilename);

            $candidature->setCv($newFilename);
            $candidature->setUser($user);
            $candidature->setOffre($offre);
            $candidature->setStatut('en_attente');
            $candidature->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($candidature);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Votre candidature a été envoyée avec succès !'
            );

            return $this->redirectToRoute('app_offre_show', [
                'id' => $offre->getId()
            ]);
        }

        return $this->render('candidature/new.html.twig', [
            'form' => $form->createView(),
            'offre' => $offre,
        ]);
    }

    #[Route(
        '/{id}/annuler',
        name: 'app_candidature_cancel',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function cancel(
        Candidature $candidature,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        // Vérifier que la candidature appartient au client connecté.
        if (
            !$user instanceof User ||
            $candidature->getUser()->getId() !== $user->getId()
        ) {
            throw $this->createAccessDeniedException();
        }

        // Vérifier le jeton CSRF.
        if (!$this->isCsrfTokenValid(
            'annuler' . $candidature->getId(),
            $request->request->get('_token')
        )) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_candidature_index');
        }

        // Seules les candidatures en attente peuvent être annulées.
        if ($candidature->getStatut() !== 'en_attente') {
            $this->addFlash(
                'warning',
                'Vous ne pouvez annuler que les candidatures en attente.'
            );

            return $this->redirectToRoute('app_candidature_index');
        }

        // Récupérer le nom du CV avant la suppression.
        $cvFilename = $candidature->getCv();

        // Supprimer la candidature de la base de données.
        $entityManager->remove($candidature);
        $entityManager->flush();

        // Supprimer également le fichier CV privé.
        if (preg_match('/^[a-f0-9]{32}\.pdf$/', $cvFilename)) {
            $cvPath = $this->getParameter('kernel.project_dir')
                . '/var/uploads/candidatures/' . $cvFilename;

            if (is_file($cvPath)) {
                unlink($cvPath);
            }
        }

        $this->addFlash(
            'success',
            'Votre candidature a été annulée avec succès.'
        );

        return $this->redirectToRoute('app_candidature_index');
    }
}
