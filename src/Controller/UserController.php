<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\UploadedFileRepository; // Assurez-vous d'avoir ce repository si vous avez une entité UploadedFile

#[Route('/user')]
#[IsGranted('ROLE_USER')]
class UserController extends AbstractController
{
    #[Route('/my-files', name: 'app_user_my_files')]
    public function myFiles(UploadedFileRepository $uploadedFileRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Vous devez être connecté pour voir vos fichiers.');
        }

        // Récupérer les fichiers uploadés par l'utilisateur actuel
        $myFiles = $uploadedFileRepository->findBy(['uploadedBy' => $user], ['uploadedAt' => 'DESC']);

        return $this->render('user/my_files.html.twig', [
            'my_files' => $myFiles,
        ]);
    }

    // La route pour le profil utilisateur (déjà implémentée précédemment)
    // #[Route('/profile/edit', name: 'app_profile_edit')]
    // public function editProfile(...): Response { ... }
}
