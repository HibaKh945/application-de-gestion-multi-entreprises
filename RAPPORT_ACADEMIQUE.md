# Rapport Académique : Plateforme de Gestion Multi-Entreprises

## Table des matières

1. [Introduction](#introduction)
2. [Architecture générale](#architecture-générale)
3. [Technologies utilisées](#technologies-utilisées)
4. [Modèle de données](#modèle-de-données)
5. [Système de sécurité et gestion des rôles](#système-de-sécurité-et-gestion-des-rôles)
6. [Fonctionnalités principales](#fonctionnalités-principales)
7. [Structure du code](#structure-du-code)
8. [Analyse technique](#analyse-technique)
9. [Conclusion](#conclusion)

---

## 1. Introduction

Cette plateforme web est une application de gestion multi-entreprises développée avec le framework Symfony 6.4. Elle permet la gestion centralisée d'entreprises, d'utilisateurs et de fichiers avec un système d'analyse automatisée. La plateforme implémente une architecture hiérarchique de rôles permettant une séparation claire des responsabilités entre administrateurs globaux, managers d'entreprise et utilisateurs standards.

### 1.1 Objectifs de la plateforme

- Gestion multi-entreprises avec isolation des données
- Système d'authentification et d'autorisation robuste
- Upload et analyse de fichiers
- Interface d'administration hiérarchique
- Gestion des utilisateurs par entreprise

---

## 2. Architecture générale

### 2.1 Architecture MVC (Model-View-Controller)

La plateforme suit le pattern architectural MVC standard de Symfony :

- **Modèle** : Entités Doctrine (`Entity/`) représentant les données métier
- **Vue** : Templates Twig (`templates/`) pour l'affichage
- **Contrôleur** : Contrôleurs Symfony (`Controller/`) gérant la logique applicative

### 2.2 Architecture en couches

```
┌─────────────────────────────────────┐
│     Couche Présentation (Twig)     │
├─────────────────────────────────────┤
│   Couche Contrôleur (Controllers)   │
├─────────────────────────────────────┤
│   Couche Service (Repositories)     │
├─────────────────────────────────────┤
│   Couche Modèle (Entities)          │
├─────────────────────────────────────┤
│   Couche Persistance (Doctrine ORM) │
└─────────────────────────────────────┘
```

### 2.3 Séparation des responsabilités

- **AdminController** : Gestion globale (entreprises, tous les utilisateurs)
- **ManagerController** : Gestion au niveau entreprise (utilisateurs de l'entreprise, fichiers de l'entreprise)
- **UserController** : Fonctionnalités utilisateur standard (mes fichiers)
- **DashboardController** : Tableau de bord commun
- **SecurityController** : Authentification et gestion de session
- **ProfileController** : Gestion du profil utilisateur

---

## 3. Technologies utilisées

### 3.1 Backend

- **PHP 8.1+** : Langage de programmation principal
- **Symfony 6.4** : Framework PHP moderne et robuste
- **Doctrine ORM 3.5** : ORM pour la gestion de la base de données
- **Doctrine Migrations** : Gestion des versions de schéma de base de données
- **Doctrine Fixtures** : Génération de données de test

### 3.2 Frontend

- **Twig 3.x** : Moteur de template
- **Webpack Encore** : Bundler pour les assets
- **Stimulus** : Framework JavaScript minimaliste
- **Turbo** : Amélioration des performances de navigation
- **Bootstrap** : Framework CSS (via template)

### 3.3 Sécurité

- **Symfony Security Bundle** : Système d'authentification et d'autorisation
- **Password Hashing** : Hachage automatique des mots de passe
- **CSRF Protection** : Protection contre les attaques CSRF
- **Remember Me** : Authentification persistante (1 semaine)

### 3.4 Base de données

- **MySQL/MariaDB** : SGBD relationnel
- **Doctrine DBAL 3.x** : Abstraction de la base de données

### 3.5 Outils de développement

- **PHPUnit 9.5** : Framework de tests unitaires
- **Symfony Web Profiler** : Outil de débogage
- **Monolog** : Système de logging

---

## 4. Modèle de données

### 4.1 Entités principales

#### 4.1.1 Entité `User`

L'entité `User` représente un utilisateur de la plateforme avec les propriétés suivantes :

```12:58:src/Entity/User.php
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'L\'email ne peut pas être vide')]
    #[Assert\Email(message: 'L\'email n\'est pas valide')]
    private ?string $email = null;

    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le prénom ne peut pas être vide')]
    #[Assert\Length(min: 2, max: 100, minMessage: 'Le prénom doit faire au moins 2 caractères')]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom ne peut pas être vide')]
    #[Assert\Length(min: 2, max: 100, minMessage: 'Le nom doit faire au moins 2 caractères')]
    private ?string $lastName = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(targetEntity: Company::class, inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Company $company = null;

    #[ORM\OneToMany(targetEntity: UploadedFile::class, mappedBy: 'user', orphanRemoval: false)]
    private Collection $uploadedFiles;
```

**Relations :**
- `ManyToOne` vers `Company` : Un utilisateur peut appartenir à une entreprise (nullable pour les admins globaux)
- `OneToMany` vers `UploadedFile` : Un utilisateur peut avoir plusieurs fichiers uploadés

#### 4.1.2 Entité `Company`

L'entité `Company` représente une entreprise avec les propriétés suivantes :

```12:41:src/Entity/Company.php
class Company
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom de l\'entreprise ne peut pas être vide.')]
    #[Assert\Length(min: 2, max: 255, minMessage: 'Le nom doit faire au moins {{ limit }} caractères.')]
    private ?string $name = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: User::class, mappedBy: 'company', orphanRemoval: false)]
    private Collection $users;

    #[ORM\OneToMany(targetEntity: UploadedFile::class, mappedBy: 'company', orphanRemoval: false)]
    private Collection $uploadedFiles;
```

**Relations :**
- `OneToMany` vers `User` : Une entreprise peut avoir plusieurs utilisateurs
- `OneToMany` vers `UploadedFile` : Une entreprise peut avoir plusieurs fichiers

#### 4.1.3 Entité `UploadedFile`

L'entité `UploadedFile` représente un fichier uploadé avec les propriétés suivantes :

```11:46:src/Entity/UploadedFile.php
class UploadedFile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom original du fichier ne peut pas être vide.')]
    private ?string $originalName = null;

    #[ORM\Column(length: 255)]
    private ?string $fileName = null;

    #[ORM\Column(length: 50)]
    private ?string $mimeType = null;

    #[ORM\Column]
    private ?int $size = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $uploadedAt = null;

    #[ORM\Column(length: 50)]
    private ?string $status = 'pending';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $analysisResult = null;

    #[ORM\ManyToOne(inversedBy: 'uploadedFiles')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'uploadedFiles')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Company $company = null;
```

**Relations :**
- `ManyToOne` vers `User` : Un fichier appartient obligatoirement à un utilisateur
- `ManyToOne` vers `Company` : Un fichier peut être associé à une entreprise (nullable)

**Statuts possibles :** `pending`, `processing`, `completed`, `failed`

### 4.2 Schéma de base de données

Le schéma de base de données comprend les tables suivantes :

- **`user`** : Utilisateurs de la plateforme
- **`company`** : Entreprises
- **`uploaded_file`** : Fichiers uploadés
- **`messenger_messages`** : Messages pour le système de queue (Symfony Messenger)

### 4.3 Relations entre entités

```
Company (1) ────< (N) User
Company (1) ────< (N) UploadedFile
User (1) ────< (N) UploadedFile
```

---

## 5. Système de sécurité et gestion des rôles

### 5.1 Hiérarchie des rôles

La plateforme implémente une hiérarchie de rôles à trois niveaux :

```43:46:config/packages/security.yaml
    role_hierarchy:
        ROLE_MANAGER:     [ROLE_USER] # Un manager a toutes les permissions d'un utilisateur normal
        ROLE_ADMIN:       [ROLE_MANAGER, ROLE_ALLOWED_TO_SWITCH] # Un administrateur global a toutes les permissions d'un manager, plus la permission de "switcher" d'utilisateur (utile pour le debug)
```

**Rôles :**
1. **ROLE_USER** : Utilisateur standard
   - Accès au dashboard
   - Gestion de son profil
   - Upload et consultation de ses fichiers

2. **ROLE_MANAGER** : Manager d'entreprise (hérite de ROLE_USER)
   - Toutes les permissions d'un utilisateur
   - Gestion des utilisateurs de son entreprise
   - Consultation des fichiers de son entreprise
   - Création/modification/suppression d'utilisateurs dans son entreprise

3. **ROLE_ADMIN** : Administrateur global (hérite de ROLE_MANAGER et ROLE_USER)
   - Toutes les permissions d'un manager
   - Gestion de toutes les entreprises
   - Gestion de tous les utilisateurs
   - Accès complet à la plateforme

### 5.2 Configuration de sécurité

#### 5.2.1 Authentification

```13:41:config/packages/security.yaml
    firewalls:
        dev:
            pattern: ^/(_(profiler|wdt)|css|images|js)/
            security: false
        main:
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: app_login
                check_path: app_login
                default_target_path: app_dashboard
                always_use_default_target_path: false
                use_referer: true
                username_parameter: email
                password_parameter: password
                enable_csrf: true
                csrf_parameter: _csrf_token
                csrf_token_id: authenticate
            remember_me:
                secret: '%kernel.secret%'
                lifetime: 604800 # 1 semaine en secondes
                path: /
                always_remember_me: false
                remember_me_parameter: _remember_me
            logout:
                path: app_logout
                target: app_login
                invalidate_session: true
                delete_cookies: true
```

#### 5.2.2 Contrôle d'accès

```48:63:config/packages/security.yaml
    access_control:
        - { path: ^/login$, roles: PUBLIC_ACCESS }
        - { path: ^/register, roles: PUBLIC_ACCESS }
        - { path: ^/reset-password, roles: PUBLIC_ACCESS }
        - { path: ^/profile, roles: ROLE_USER }
        - { path: ^/manager, roles: ROLE_MANAGER }
        - { path: ^/admin, roles: ROLE_ADMIN }
        - { path: ^/companies, roles: ROLE_ADMIN }
        - { path: ^/all-users, roles: ROLE_ADMIN }
        - { path: ^/, roles: ROLE_USER }
```

### 5.3 Hachage des mots de passe

Les mots de passe sont hachés automatiquement via le système de hachage de Symfony :

```3:4:config/packages/security.yaml
    password_hashers:
        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'
```

---

## 6. Fonctionnalités principales

### 6.1 Gestion des entreprises (Admin uniquement)

L'administrateur global peut :
- Créer de nouvelles entreprises
- Lister toutes les entreprises
- Modifier les informations d'une entreprise
- Supprimer une entreprise

**Contrôleur :** `AdminController`

```31:59:src/Controller/AdminController.php
    #[Route('/companies', name: 'app_admin_companies')]
    public function listCompanies(CompanyRepository $companyRepository): Response
    {
        $companies = $companyRepository->findAll();

        return $this->render('admin/company/index.html.twig', [
            'companies' => $companies,
        ]);
    }

    #[Route('/company/new', name: 'app_admin_company_new')]
    public function newCompany(Request $request, EntityManagerInterface $entityManager): Response
    {
        $company = new Company();
        $form = $this->createForm(CompanyType::class, $company);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($company);
            $entityManager->flush();

            $this->addFlash('success', 'L\'entreprise a été créée avec succès.');
            return $this->redirectToRoute('app_admin_companies');
        }

        return $this->render('admin/company/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }
```

### 6.2 Gestion des utilisateurs

#### 6.2.1 Par l'administrateur global

L'administrateur peut gérer tous les utilisateurs de toutes les entreprises :
- Créer des utilisateurs avec n'importe quel rôle
- Assigner des utilisateurs à n'importe quelle entreprise
- Modifier les rôles et informations de tous les utilisateurs
- Supprimer n'importe quel utilisateur

```92:131:src/Controller/AdminController.php
    #[Route('/users', name: 'app_admin_users')]
    public function listAllUsers(UserRepository $userRepository): Response
    {
        $users = $userRepository->findAll();

        return $this->render('admin/user/index.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/user/new', name: 'app_admin_user_new')]
    public function newUserByAdmin(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $user = new User();
        $form = $this->createForm(UserEditAdminType::class, $user, ['is_new' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword(
                $passwordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );
            $user->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'L\'utilisateur a été créé avec succès par l\'administrateur.');
            return $this->redirectToRoute('app_admin_users');
        }

        return $this->render('admin/user/new.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ]);
    }
```

#### 6.2.2 Par le manager d'entreprise

Le manager peut gérer uniquement les utilisateurs de son entreprise :
- Créer des utilisateurs avec le rôle ROLE_USER uniquement
- Les utilisateurs créés sont automatiquement assignés à son entreprise
- Modifier les informations des utilisateurs de son entreprise
- Supprimer les utilisateurs de son entreprise

```29:91:src/Controller/ManagerController.php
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
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setRoles(['ROLE_USER']);
            $user->setCompany($company);
            $user->setPassword(
                $passwordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );
            $user->setCreatedAt(new \DateTimeImmutable());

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
```

### 6.3 Gestion des fichiers

#### 6.3.1 Upload de fichiers (Utilisateur)

Les utilisateurs peuvent uploader des fichiers qui sont associés à leur compte et à leur entreprise.

```15:29:src/Controller/UserController.php
    #[Route('/my-files', name: 'app_user_my_files')]
    public function myFiles(UploadedFileRepository $uploadedFileRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Vous devez être connecté pour voir vos fichiers.');
        }

        $myFiles = $uploadedFileRepository->findBy(['uploadedBy' => $user], ['uploadedAt' => 'DESC']);

        return $this->render('user/my_files.html.twig', [
            'my_files' => $myFiles,
        ]);
    }
```

#### 6.3.2 Consultation des fichiers d'entreprise (Manager)

Les managers peuvent consulter tous les fichiers uploadés par les utilisateurs de leur entreprise.

```150:169:src/Controller/ManagerController.php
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

        $companyFiles = $uploadedFileRepository->findByCompany($company);

        return $this->render('manager/uploaded_file/index.html.twig', [
            'company_files' => $companyFiles,
            'company' => $company,
        ]);
    }
```

### 6.4 Système d'analyse de fichiers

Les fichiers uploadés peuvent être analysés avec un système de statuts :
- **pending** : En attente d'analyse
- **processing** : Analyse en cours
- **completed** : Analyse terminée
- **failed** : Échec de l'analyse

Le résultat de l'analyse est stocké dans le champ `analysisResult` de l'entité `UploadedFile`.

---

## 7. Structure du code

### 7.1 Organisation des dossiers

```
projet_2mois/
├── src/
│   ├── Controller/          # Contrôleurs MVC
│   │   ├── AdminController.php
│   │   ├── ManagerController.php
│   │   ├── UserController.php
│   │   ├── DashboardController.php
│   │   ├── SecurityController.php
│   │   └── ProfileController.php
│   ├── Entity/              # Entités Doctrine
│   │   ├── User.php
│   │   ├── Company.php
│   │   └── UploadedFile.php
│   ├── Repository/          # Repositories Doctrine
│   │   ├── UserRepository.php
│   │   ├── CompanyRepository.php
│   │   └── UploadedFileRepository.php
│   ├── Form/                # Formulaires Symfony
│   │   ├── RegistrationFormType.php
│   │   ├── ProfileFormType.php
│   │   └── UserEditAdminType.php
│   ├── DataFixtures/        # Données de test
│   │   └── AppFixture.php
│   └── Kernel.php           # Point d'entrée de l'application
├── templates/               # Templates Twig
│   ├── admin/
│   ├── manager/
│   ├── user/
│   ├── dashboard/
│   └── base.html.twig
├── config/                  # Configuration Symfony
│   ├── packages/
│   └── routes.yaml
├── migrations/              # Migrations Doctrine
├── public/                  # Point d'entrée web
└── tests/                   # Tests unitaires
```

### 7.2 Patterns de conception utilisés

1. **Repository Pattern** : Abstraction de l'accès aux données via les repositories Doctrine
2. **Dependency Injection** : Injection de dépendances via le conteneur Symfony
3. **Form Builder Pattern** : Création de formulaires via Symfony Forms
4. **Entity-Attribute Mapping** : Mapping ORM via attributs PHP 8

### 7.3 Validation des données

La validation est effectuée via les contraintes Symfony Validator :

```19:22:src/Entity/Company.php
    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom de l\'entreprise ne peut pas être vide.')]
    #[Assert\Length(min: 2, max: 255, minMessage: 'Le nom doit faire au moins {{ limit }} caractères.')]
    private ?string $name = null;
```

---

## 8. Analyse technique

### 8.1 Points forts de l'architecture

1. **Séparation claire des responsabilités** : Chaque contrôleur gère un domaine spécifique
2. **Hiérarchie de rôles bien définie** : Système de permissions granulaire
3. **Isolation des données par entreprise** : Sécurité au niveau applicatif
4. **Utilisation des standards Symfony** : Code maintenable et extensible
5. **Validation intégrée** : Contraintes de validation au niveau des entités

### 8.2 Sécurité implémentée

- ✅ Authentification par formulaire avec CSRF
- ✅ Hachage sécurisé des mots de passe
- ✅ Contrôle d'accès basé sur les rôles
- ✅ Protection CSRF sur les formulaires
- ✅ Remember Me avec expiration
- ✅ Validation des entrées utilisateur

### 8.3 Points d'amélioration potentiels

1. **API REST** : Ajout d'une API REST pour l'intégration avec d'autres systèmes
2. **Tests unitaires** : Augmentation de la couverture de tests
3. **Logging avancé** : Logs détaillés des actions administratives
4. **Audit trail** : Traçabilité des modifications importantes
5. **Rate limiting** : Protection contre les abus (brute force, uploads massifs)
6. **Gestion des erreurs** : Pages d'erreur personnalisées
7. **Internationalisation** : Support multi-langues

### 8.4 Performance

- Utilisation de Doctrine avec lazy loading pour optimiser les requêtes
- Cache Symfony pour améliorer les performances
- Assets compilés via Webpack Encore

---

## 9. Conclusion

Cette plateforme de gestion multi-entreprises démontre une architecture solide basée sur Symfony 6.4. Elle implémente efficacement :

- Un système de gestion multi-entreprises avec isolation des données
- Une hiérarchie de rôles claire et sécurisée
- Une gestion complète des utilisateurs et des fichiers
- Une architecture MVC bien structurée
- Des mécanismes de sécurité robustes

Le code suit les bonnes pratiques Symfony et utilise les fonctionnalités modernes de PHP 8.1+. La plateforme est extensible et peut être facilement enrichie de nouvelles fonctionnalités.

### 9.1 Technologies maîtrisées

- Framework Symfony 6.4
- Doctrine ORM 3.5
- Twig 3.x
- PHP 8.1+
- Architecture MVC
- Sécurité web (authentification, autorisation, CSRF)
- Gestion de base de données relationnelle

### 9.2 Compétences démontrées

- Conception et développement d'applications web complexes
- Gestion de la sécurité et des permissions
- Modélisation de données relationnelles
- Utilisation de frameworks PHP modernes
- Architecture logicielle et patterns de conception

---

**Date de rédaction :** 2025  
**Version du rapport :** 1.0  
**Framework utilisé :** Symfony 6.4  
**Langage :** PHP 8.1+

