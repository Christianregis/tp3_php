<?php

namespace App\Repository;

use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Profil>
 */
class ProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profil::class);
    }

    //    /**
    //     * @return Profil[] Returns an array of Profil objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Profil
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * @param $dateInscription
     * @return Profil[]
     */
    public function findByDateInscription($dateInscription): array {
        return $this->createQueryBuilder('p')
            ->where('p.dateInscription = :dateInscription')
            ->setParameter('dateInscription', $dateInscription)
            ->orderBy('p.dateInscription', 'DESC')
            ->setMaxResults(3)
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche les profils actifs, triés par pseudo ; une valeur vide signifie « aucun filtre ».
     * @return Profil[]
     */
    public function rechercher(string $ville, string $pseudo): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.pseudo', 'ASC');

        if ($ville !== '') {
            $qb->andWhere('p.ville = :ville')
                ->setParameter('ville', $ville);
        }

        if ($pseudo !== '') {
            $qb->andWhere('p.pseudo LIKE :pseudo')
                ->setParameter('pseudo', '%' . $pseudo . '%');
        }

        return $qb->getQuery()->getResult();
    }
}
