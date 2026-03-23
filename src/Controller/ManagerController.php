<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType; // Vous devrez créer ce formulaire
use App\Repository\UserRepository;
use App\Repository\UploadedFileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // Pour hacher les mots de passe

#[Route('/manager')]
#[IsGranted('ROLE_MANAGER')]
class ManagerController extends AbstractController
{
    #[Route('/dashboard', name: 'app_manager_dashboard')]
    public function dashboard(): Response
    {
        // Le dashboard principal du manager peut être le même que le dashboard général
        // mais avec un contenu conditionnel basé sur le rôle.
        return $this->redirectToRoute('app_dashboard');
    }

    #[Route('/users', name: 'app_manager_users')]
    public function listUsers(UserRepository $userRepository): Response
    {
        /** @var User $manager */
        $manager = $this->getUser();
        $company = $manager->getCompany();

        if (!$company) {
            $this->addFlash('error', 'Votre compte manager n\'est pas associé à une entreprise.');
            return $this->redirectToRoute('app_dashboard');
        }

        // Récupérer tous les utilisateurs (non-managers) de cette entreprise
        $usersInCompany = $userRepository->findUsersByCompany($company);

        return $this->render('manager/user/index.html.twig', [
            'users' => $usersInCompany,
            'company' => $company,
        ]);
    }

    #[Route('/user/new', name: 'app_manager_user_new')]
    public function newUser(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        /** @var User $manager */
        $manager = $this->getUser();
        $company = $manager->getCompany();

        if (!$company) {
            $this->addFlash('error', 'Votre compte manager n\'est pas associé à une entreprise.');
            return $this->redirectToRoute('app_dashboard');
        }

        $user = new User();
        $form = $this->createForm(UserType::class, $user); // Vous devrez créer ce formulaire
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Assigner le rôle ROLE_USER par défaut
            $user->setRoles(['ROLE_USER']);
            // Assigner l'entreprise du manager au nouvel utilisateur
            $user->setCompany($company);
            // Hacher le mot de passe
            $user->setPassword(
                $passwordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData() // Assurez-vous d'avoir un champ plainPassword dans UserType
                )
            );
            $user->setCreatedAt(new \DateTimeImmutable()); // Définir la date de création

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'L\'utilisateur a été créé avec succès.');
            return $this->redirectToRoute('app_manager_users');
        }

        return $this->render('manager/user/new.html.twig', [
            'form' => $form->createView(),
            'company' => $company,
        ]);
    }

    #[Route('/user/{id}/edit', name: 'app_manager_user_edit', methods: ['GET', 'POST'])]
    public function editUser(Request $request, User $user, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        /** @var User $manager */
        $manager = $this->getUser();
        $company = $manager->getCompany();

        if (!$company || $user->getCompany() !== $company) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à modifier cet utilisateur.');
        }

        $form = $this->createForm(UserType::class, $user); // Vous devrez créer ce formulaire
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Si le mot de passe est modifié
            if ($form->get('plainPassword')->getData()) {
                $user->setPassword(
                    $passwordHasher->hashPassword(
                        $user,
                        $form->get('plainPassword')->getData()
                    )
                );
            }
            $entityManager->flush();

            $this->addFlash('success', 'L\'utilisateur a été mis à jour avec succès.');
            return $this->redirectToRoute('app_manager_users');
        }

        return $this->render('manager/user/edit.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
            'company' => $company,
        ]);
    }

    #[Route('/user/{id}', name: 'app_manager_user_delete', methods: ['POST'])]
    public function deleteUser(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        /** @var User $manager */
        $manager = $this->getUser();
        $company = $manager->getCompany();

        if (!$company || $user->getCompany() !== $company) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à supprimer cet utilisateur.');
        }

        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
            $this->addFlash('success', 'L\'utilisateur a été supprimé avec succès.');
        }

        return $this->redirectToRoute('app_manager_users');
    }

    #[Route('/company-files', name: 'app_manager_company_files')]
    public function companyFiles(UploadedFileRepository $uploadedFileRepository): Response
    {
        /** @var User $manager */
        $manager = $this->getUser();
        $company = $manager->getCompany();

        if (!$company) {
            $this->addFlash('error', 'Votre compte manager n\'est pas associé à une entreprise.');
            return $this->redirectToRoute('app_dashboard');
        }

        // Récupérer tous les fichiers uploadés par les utilisateurs de cette entreprise
        $companyFiles = $uploadedFileRepository->findByCompany($company); // Vous devrez ajouter cette méthode à UploadedFileRepository

        return $this->render('manager/uploaded_file/index.html.twig', [
            'company_files' => $companyFiles,
            'company' => $company,
        ]);
    }
}
