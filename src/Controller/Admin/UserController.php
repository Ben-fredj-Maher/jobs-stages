<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/utilisateurs')]
#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{
    #[Route('/', name: 'admin_user_index', methods: ['GET'])]
    public function index(
        Request $request,
        UserRepository $userRepository
    ): Response {
        $search = trim($request->query->get('search', ''));

        if ($search !== '') {
            $users = $userRepository->createQueryBuilder('u')
                ->where('u.nom LIKE :search')
                ->orWhere('u.prenom LIKE :search')
                ->orWhere('u.email LIKE :search')
                ->setParameter('search', '%' . $search . '%')
                ->orderBy('u.id', 'DESC')
                ->getQuery()
                ->getResult();
        } else {
            $users = $userRepository->findBy([], ['id' => 'DESC']);
        }

        $totalUsers = $userRepository->count([]);

        $adminCount = $userRepository->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :adminRole')
            ->setParameter('adminRole', '%ROLE_ADMIN%')
            ->getQuery()
            ->getSingleScalarResult();

        $clientCount = $totalUsers - $adminCount;

        return $this->render('admin/user/index.html.twig', [
            'users' => $users,
            'search' => $search,
            'totalUsers' => $totalUsers,
            'clientCount' => $clientCount,
            'adminCount' => $adminCount,
        ]);
    }

    #[Route('/{id}', name: 'admin_user_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('admin/user/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_user_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        User $user,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if ($user === $this->getUser()) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->redirectToRoute('admin_user_index');
        }

        if (!$this->isCsrfTokenValid(
            'delete_user_' . $user->getId(),
            $request->request->get('_token')
        )) {
            $this->addFlash('error', 'La vérification de sécurité a échoué.');

            return $this->redirectToRoute('admin_user_index');
        }

        try {
            $entityManager->remove($user);
            $entityManager->flush();

            $this->addFlash('success', 'Le compte utilisateur a été supprimé avec succès.');
        } catch (ForeignKeyConstraintViolationException $exception) {
            $this->addFlash(
                'error',
                'Impossible de supprimer cet utilisateur : il possède des candidatures ou des favoris associés.'
            );
        }

        return $this->redirectToRoute('admin_user_index');
    }
}
