<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\EncyclopediaArticle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EncyclopediaArticle>
 */
class EncyclopediaArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EncyclopediaArticle::class);
    }
}
