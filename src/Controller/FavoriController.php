<?php

namespace App\Controller;

use App\Entity\Favori;
use App\Entity\Offre;
use App\Entity\User;
use App\Repository\FavoriRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/favoris')]
#[IsGranted('ROLE_USER')]
class FavoriController extends AbstractController
{
    // Afficher les favoris du client connecté
    #[Route('/', name: 'app_favori_index', methods: ['GET'])]
    public function index(FavoriRepository $favoriRepository): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $favoris = $favoriRepository->findBy(
            ['user' => $user],
            ['id' => 'DESC']
        );

        return $this->render('favori/index.html.twig', [
            'favoris' => $favoris,
        ]);
    }

    // Ajouter une offre aux favoris
    #[Route(
        '/ajouter/{id}',
        name: 'app_favori_add',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function add(
        Offre $offre,
        Request $request,
        FavoriRepository $favoriRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (!$offre->isActive()) {
            $this->addFlash('danger', 'Cette offre n’est plus disponible.');

            return $this->redirectToRoute('app_offre_index');
        }

        if (!$this->isCsrfTokenValid(
            'ajouter_favori_' . $offre->getId(),
            $request->request->get('_token')
        )) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_offre_show', [
                'id' => $offre->getId()
            ]);
        }

        $favoriExistant = $favoriRepository->findOneBy([
            'user' => $user,
            'offre' => $offre,
        ]);

        if ($favoriExistant) {
            $this->addFlash('warning', 'Cette offre est déjà dans vos favoris.');
        } else {
            $favori = new Favori();
            $favori->setUser($user);
            $favori->setOffre($offre);

            $entityManager->persist($favori);
            $entityManager->flush();

            $this->addFlash('success', 'Offre ajoutée à vos favoris !');
        }

        return $this->redirectToRoute('app_offre_show', [
            'id' => $offre->getId()
        ]);
    }

    // Retirer une offre des favoris
    #[Route(
        '/supprimer/{id}',
        name: 'app_favori_remove',
        methods: ['POST'],
        requirements: ['id' => '\d+']
    )]
    public function remove(
        Favori $favori,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if (
            !$user instanceof User ||
            $favori->getUser()->getId() !== $user->getId()
        ) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid(
            'supprimer_favori_' . $favori->getId(),
            $request->request->get('_token')
        )) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_favori_index');
        }

        $entityManager->remove($favori);
        $entityManager->flush();

        $this->addFlash('success', 'Offre retirée de vos favoris.');

        return $this->redirectToRoute('app_favori_index');
    }
}
