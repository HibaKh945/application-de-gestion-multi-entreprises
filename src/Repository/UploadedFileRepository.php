<?php

namespace App\Repository;

use App\Entity\UploadedFile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UploadedFile>
 *
 * @method UploadedFile|null find($id, $lockMode = null, $lockVersion = null)
 * @method UploadedFile|null findOneBy(array $criteria, array $orderBy = null)
 * @method UploadedFile[]    findAll()
 * @method UploadedFile[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UploadedFileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UploadedFile::class);
    }

    public function save(UploadedFile $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(UploadedFile $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    // Exemple de méthode personnalisée : trouver les fichiers uploadés par un utilisateur
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('uf')
            ->andWhere('uf.user = :user')
            ->setParameter('user', $user)
            ->orderBy('uf.uploadedAt', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }

    // Exemple de méthode personnalisée : trouver les fichiers uploadés pour une entreprise
    public function findByCompany(Company $company): array
    {
        return $this->createQueryBuilder('uf')
            ->andWhere('uf.company = :company')
            ->setParameter('company', $company)
            ->orderBy('uf.uploadedAt', 'DESC')
            ->getQuery()
            ->getResult()
        ;
    }
}