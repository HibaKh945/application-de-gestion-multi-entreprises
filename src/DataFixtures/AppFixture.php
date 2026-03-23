<?php

namespace App\DataFixtures;

use App\Entity\Company;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Créer un utilisateur avec le rôle ROLE_ADMIN (qui est maintenant le plus élevé)
        $adminUser = new User();
        $adminUser->setEmail('admin@example.com'); // Email pour l'admin
        $adminUser->setFirstName('Admin');
        $adminUser->setLastName('Principal');
        $adminUser->setRoles(['ROLE_USER', 'ROLE_ADMIN']); // Rôles pour l'admin
        $adminUser->setCreatedAt(new \DateTimeImmutable());
        

        $hashedPasswordAdmin = $this->passwordHasher->hashPassword(
            $adminUser,
            'adminpass' // Mot de passe pour l'admin
        );
        $adminUser->setPassword($hashedPasswordAdmin);

        $manager->persist($adminUser);


        // 2. Créer une entreprise (que l'admin pourrait avoir créée)
        $company = new Company();
        $company->setName('Ma Super Entreprise');
        $manager->persist($company);

        // 3. Créer un utilisateur avec le rôle ROLE_MANAGER
        // Cet utilisateur est "ajouté" par l'admin à l'entreprise
        $managerUser = new User();
        $managerUser->setEmail('manager@example.com');
        $managerUser->setFirstName('Jean');
        $managerUser->setLastName('Manager');
        $managerUser->setRoles(['ROLE_USER', 'ROLE_MANAGER']);
        $managerUser->setCreatedAt(new \DateTimeImmutable());
        $managerUser->setCompany($company); // Lier l'utilisateur à l'entreprise

        $hashedPasswordManager = $this->passwordHasher->hashPassword(
            $managerUser,
            'password' // Mot de passe pour le manager
        );
        $managerUser->setPassword($hashedPasswordManager);

        $manager->persist($managerUser);

        // 4. Créer un utilisateur simple
        $simpleUser = new User();
        $simpleUser->setEmail('user@example.com');
        $simpleUser->setFirstName('Pierre');
        $simpleUser->setLastName('Utilisateur');
        $simpleUser->setRoles(['ROLE_USER']);
        $simpleUser->setCreatedAt(new \DateTimeImmutable());
        $simpleUser->setCompany($company); // Lier l'utilisateur à l'entreprise

        $hashedPasswordUser = $this->passwordHasher->hashPassword(
            $simpleUser,
            'userpass' // Mot de passe pour l'utilisateur simple
        );
        $simpleUser->setPassword($hashedPasswordUser);

        $manager->persist($simpleUser);


        $manager->flush(); // Enregistrer toutes les entités dans la base de données
    }
}
